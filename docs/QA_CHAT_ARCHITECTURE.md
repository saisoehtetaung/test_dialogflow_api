# QA Chat — GCP / Dialogflow Architecture

Event Q&A Chat သည် browser → **Laravel** → **Dialogflow CX (Playbook)** → (လိုအပ်ရင်) **Laravel Tool API** → answer ပြန်ပေးသည့် loop ဖြင့် အလုပ်လုပ်သည်။ Intent analysis အတွက် **Gemini API** ကို သီးခြား ခေါ်သည်။

**Related docs**

- [DIALOGFLOW_PLAYBOOK_SETUP.md](DIALOGFLOW_PLAYBOOK_SETUP.md) — Playbook + OpenAPI tool setup
- [DIALOGFLOW_TOOLS.md](DIALOGFLOW_TOOLS.md) — Tool definitions and playbook instructions

---

## 1. Architecture Overview

```mermaid
flowchart TB
    subgraph Browser["Browser (Visitor)"]
        UI["QA Chat UI<br/>qa-chat.js"]
    end

    subgraph Laravel["Laravel App"]
        Web["Web Routes<br/>/events/{event}/qa/*"]
        API["API Routes<br/>/api/tools/*<br/>/api/analyze-intent"]
        QC["QaChatController"]
        QAS["QaChatService"]
        AIC["AiConciergeService"]
        DFD["DialogflowCxDao"]
        GAD["GoogleAuthDao"]
        DTC["DialogflowToolController"]
        Cache[("Cache<br/>df_tool_ctx:*")]
        DB[("MySQL<br/>qa_messages")]
    end

    subgraph GCP["Google Cloud Platform"]
        ADC["ADC Credentials<br/>gcloud auth application-default login"]
        DFCX["Dialogflow CX API<br/>detectIntent v3"]
        PB["Event Q&A Playbook<br/>+ OpenAPI Tools"]
        GEM["Gemini API<br/>generateContent"]
    end

    UI -->|"POST /qa/start, /qa/ask"| Web
    Web --> QC --> QAS
    QAS --> AIC --> DFD --> GAD
    GAD --> ADC
    DFD -->|"Bearer Token + detectIntent"| DFCX
    DFCX --> PB
    PB -->|"Tool call (HTTPS)"| API
    API --> DTC --> Cache
    DTC --> DB
    QAS --> DB
    UI -->|"Analyze Intent"| API
    API --> GEM
```

### Components

| Component | Role |
|-----------|------|
| **Browser** | Chat UI — send/receive messages |
| **Laravel Web** | Visitor chat HTTP handling |
| **GoogleAuthDao** | GCP ADC token + authenticated HTTP client |
| **DialogflowCxDao** | Dialogflow CX `detectIntent` API calls |
| **Dialogflow CX Playbook** | AI agent — conversation + tool orchestration |
| **Laravel Tool API** | Event / booth / visitor data for Playbook tools |
| **Gemini API** | Optional chat transcript intent analysis |

---

## 2. GCP Authentication (ADC)

Laravel calls Dialogflow via **Application Default Credentials (ADC)**, not a service-account JSON file in the repo.

```mermaid
sequenceDiagram
    participant Dev as Developer / Server
    participant GAD as GoogleAuthDao
    participant GC as Google Client (PHP)
    participant GCP as Google OAuth
    participant DF as Dialogflow CX API

    Note over Dev: gcloud auth application-default login<br/>.env: GOOGLE_CLOUD_PROJECT_ID

    Dev->>GAD: detectIntent() via httpClient()
    GAD->>GC: useApplicationDefaultCredentials()
    GC->>GCP: fetchAccessTokenWithAssertion()
    GCP-->>GC: access_token
    GAD->>DF: POST detectIntent<br/>Authorization: Bearer {token}<br/>X-Goog-User-Project: {quota_project}
    DF-->>GAD: queryResult (AI answer)
```

### Environment variables

```env
GOOGLE_CLOUD_PROJECT_ID=your-gcp-project-id
GOOGLE_CLOUD_QUOTA_PROJECT=your-gcp-project-id
GOOGLE_DIALOGFLOW_LOCATION=global
GOOGLE_DIALOGFLOW_AGENT_ID=your-cx-agent-uuid
GOOGLE_DIALOGFLOW_PLAYBOOK_ID=your-playbook-uuid
GOOGLE_DIALOGFLOW_TIMEOUT_SECONDS=90
GOOGLE_DIALOGFLOW_LANGUAGE_CODE=en
DIALOGFLOW_TOOL_SECRET=your-random-secret
APP_URL=https://your-public-url
```

| Variable | Purpose |
|----------|---------|
| `GOOGLE_CLOUD_PROJECT_ID` | GCP project for Dialogflow agent |
| `GOOGLE_CLOUD_QUOTA_PROJECT` | Billing/quota project (required for gcloud ADC user creds) |
| `GOOGLE_DIALOGFLOW_AGENT_ID` | Dialogflow CX agent UUID |
| `GOOGLE_DIALOGFLOW_PLAYBOOK_ID` | Event Q&A Playbook UUID |
| `DIALOGFLOW_TOOL_SECRET` | Shared secret for Playbook → Laravel tool calls |
| `APP_URL` | Public HTTPS base URL (Dialogflow must reach tool endpoints) |

### Code reference

- Token + HTTP client: `app/Dao/GoogleAuthDao.php`
- Config: `config/services.php` → `google_dialogflow`

---

## 3. Dialogflow CX — detectIntent Flow

Every visitor message triggers a Dialogflow CX **`detectIntent`** call from Laravel.

```mermaid
sequenceDiagram
    participant V as Visitor Browser
    participant L as Laravel (QaChatService)
    participant AIC as AiConciergeService
    participant DFD as DialogflowCxDao
    participant DF as Dialogflow CX Playbook

    V->>L: POST /events/{event}/qa/ask<br/>{ "question": "Where is booth A?" }
    L->>L: sessionId = "reg-{registrationId}"<br/>build session parameters
    L->>AIC: sendMessage(sessionId, question, params)
    AIC->>DFD: detectIntent(...)
    DFD->>DF: POST .../sessions/{sessionId}:detectIntent<br/>queryInput.text + queryParams.parameters
    DF->>DF: Playbook reasoning<br/>(may call tools — see section 4)
    DF-->>DFD: queryResult.responseMessages
    DFD-->>AIC: extractAnswer()
    AIC-->>L: answer text
    L->>L: fallback / cleanup
    L->>L: persist to qa_messages
    L-->>V: { "question", "answer", "session_id" }
```

### API endpoint

```
POST https://dialogflow.googleapis.com/v3/projects/{PROJECT}/locations/{LOCATION}/agents/{AGENT}/sessions/{SESSION_ID}:detectIntent
```

Regional locations use `{location}-dialogflow.googleapis.com` instead of `dialogflow.googleapis.com`.

### Session ID

Stable per registration (max 36 chars):

```
reg-{registrationId}
```

Example: registration ID `42` → session `reg-42`.

Implementation: `QaChatService::dialogflowSessionId()`.

Dialogflow CX keeps **session memory** on Google's side — Laravel sends only the **current message** and session parameters, not full chat history in the request body.

### Session parameters (sent to Playbook)

| Parameter | Type | Purpose |
|-----------|------|---------|
| `df_session_key` | string | Tool API session lookup (same as session ID) |
| `event_id` | number | Event primary key |
| `event_slug` | string | Event slug |
| `visitor_name` | string | Registered visitor name |
| `occupation` | string | Visitor occupation |
| `message_count` | number | Messages already stored in DB |
| `is_new_conversation` | string | `"true"` or `"false"` |

### Request body example (Laravel → Dialogflow)

```json
{
  "queryInput": {
    "text": { "text": "Where is booth A?" },
    "languageCode": "en"
  },
  "queryParams": {
    "timeZone": "UTC",
    "currentPlaybook": "projects/.../locations/global/agents/.../playbooks/...",
    "parameters": {
      "fields": {
        "df_session_key": { "stringValue": "reg-42" },
        "event_id": { "numberValue": 1 },
        "event_slug": { "stringValue": "tech-expo-2026" },
        "visitor_name": { "stringValue": "John" },
        "occupation": { "stringValue": "student" },
        "message_count": { "numberValue": 3 },
        "is_new_conversation": { "stringValue": "false" }
      }
    }
  }
}
```

### Response parsing

Answer text is extracted from:

1. `queryResult.responseMessages[].text.text[]` (primary)
2. `queryResult.dataStoreConnectionSignals` (generative fallback)

Implementation: `DialogflowCxDao::extractAnswer()`.

---

## 4. Tool Callback Flow (Dialogflow → Laravel)

When the Playbook needs event/booth/visitor data, **Dialogflow calls back into Laravel** via OpenAPI-imported tools.

```mermaid
sequenceDiagram
    participant DF as Dialogflow CX Playbook
    participant API as Laravel /api/tools/*
    participant MW as VerifyDialogflowToolSecret
    participant DTC as DialogflowToolController
    participant Cache as Cache (df_tool_ctx)
    participant DB as MySQL

    Note over DF: Playbook decides tool is needed<br/>e.g. list booths

    DF->>API: GET /api/tools/sessions/reg-42/booths<br/>Header: X-Dialogflow-Tool-Secret
    API->>MW: verify secret
    MW->>DTC: authorized
    DTC->>Cache: resolveContext("reg-42")
    Cache-->>DTC: { event_id, registration_id }
    DTC->>DB: query Event + Booths
    DTC-->>DF: JSON { booths: [...] }
    DF->>DF: compose natural-language answer
    DF-->>Laravel: detectIntent response (final answer)
```

### Tool endpoints

Defined in `routes/api.php`, protected by `dialogflow.tool` middleware.

| Method | Path | Tool name | Returns |
|--------|------|-----------|---------|
| GET | `/api/tools/sessions/{sessionKey}/info` | getEventInfo | Event details |
| GET | `/api/tools/sessions/{sessionKey}/booths` | listBooths | All booths |
| GET | `/api/tools/sessions/{sessionKey}/booths/search?query=` | searchBooth | Matching booths |
| GET | `/api/tools/sessions/{sessionKey}/visitor` | getVisitorProfile | Visitor profile |

### Authentication

- Header: `X-Dialogflow-Tool-Secret: {DIALOGFLOW_TOOL_SECRET}`
- Middleware: `app/Http/Middleware/VerifyDialogflowToolSecret.php`
- Mismatch → `401 Unauthorized`

### Session context cache

Before each chat request, Laravel registers context so tools can resolve the event:

```
Cache key: df_tool_ctx:{sessionKey}
TTL: 4 hours
Payload: { event_id, event_slug, registration_id }
```

Implementation: `DialogflowToolContextService::register()`.

> **Local development:** Dialogflow runs in GCP and must reach Laravel over the public internet. Use **ngrok** (or similar) and set `APP_URL` to the HTTPS tunnel URL. OpenAPI tool `servers.url` must match.

---

## 5. Full User Chat Flow (Start + Ask)

```mermaid
flowchart TD
    A[Visitor registers for event<br/>opens /events/{event}/qa] --> B["Chat page load<br/>sessionId = reg-{id}"]
    B --> C[Register tool context in cache]
    B --> D{Existing messages in DB?}

    D -->|No| E[JS: POST /qa/start]
    E --> F[Laravel sends __conversation_start__<br/>to Dialogflow]
    F --> G[Save greeting to DB]
    G --> H[Show agent message in UI]

    D -->|Yes| H

    H --> I[Visitor types question + Send]
    I --> J[POST /qa/ask]
    J --> K[QaChatService::ask]
    K --> L[Dialogflow detectIntent]
    L --> M{Playbook needs tool?}
    M -->|Yes| N[Laravel Tool API]
    N --> L
    M -->|No| O[Extract answer text]
    O --> P{Fallback logic<br/>weak or empty?}
    P -->|Yes| Q[Local fallback answer]
    P -->|No| R[Dialogflow answer]
    Q --> S[Save to DB + JSON response]
    R --> S
    S --> T[Browser updates chat bubble]
```

### Conversation start

On first load, `qa-chat.js` calls `POST /events/{event}/qa/start`. If no prior messages exist, Laravel sends the magic string `__conversation_start__` to Dialogflow to trigger a greeting playbook response.

### Fallback behavior

`QaChatService` may replace or supplement Dialogflow answers when:

- Dialogflow is unavailable (timeout / connection error)
- Playbook returns empty or weak text
- Factual questions match local tool fallback patterns (`QaChatToolFallbackService`)

---

## 6. API Reference

### Web routes (visitor chat)

Middleware: `event.registered` (visitor must be registered for the event).

| Method | Path | Controller | Description |
|--------|------|------------|-------------|
| GET | `/events/{event}/qa` | `QaChatController@show` | Chat page (Blade + JS) |
| POST | `/events/{event}/qa/start` | `QaChatController@start` | Start conversation / greeting |
| POST | `/events/{event}/qa/ask` | `QaChatController@ask` | Send user question |

All web POST requests require CSRF token (`X-CSRF-TOKEN` header).

#### POST `/events/{event}/qa/start`

**Request**

```http
POST /events/{event}/qa/start
Content-Type: application/json
X-CSRF-TOKEN: {token}
```

Body: `{}`

**Response — new conversation**

```json
{
  "started": true,
  "message": "Hello John! Welcome to Tech Expo 2026...",
  "session_id": "reg-42"
}
```

**Response — already started**

```json
{
  "started": false,
  "session_id": "reg-42"
}
```

#### POST `/events/{event}/qa/ask`

**Request**

```http
POST /events/{event}/qa/ask
Content-Type: application/json
X-CSRF-TOKEN: {token}
```

```json
{
  "question": "List all booths in Hall B"
}
```

**Response**

```json
{
  "question": "List all booths in Hall B",
  "answer": "Hall B has booths A1, A2, A3...",
  "session_id": "reg-42"
}
```

**Validation:** `question` required, string, max 4096 chars.

---

### API routes (tools + intent)

#### GET `/api/tools/sessions/{sessionKey}/...` (Dialogflow → Laravel)

**Request**

```http
GET /api/tools/sessions/reg-42/booths
X-Dialogflow-Tool-Secret: {secret}
```

**Response example**

```json
{
  "booths": [
    { "name": "Organic Foods Co", "hall": "B", "booth_number": "B12" }
  ]
}
```

**Error — missing context**

```json
{
  "status": "error",
  "message": "Session context not found. Bind session_key to $session.params.df_session_key.",
  "session_key": "reg-42"
}
```

HTTP `404`.

#### POST `/api/analyze-intent` (Gemini — optional)

Triggered by **Analyze Intent (Gemini)** button in chat UI. Separate from Dialogflow.

**Request**

```http
POST /api/analyze-intent
Content-Type: application/json
X-CSRF-TOKEN: {token}
```

```json
{
  "session_id": "reg-42"
}
```

**Response**

```json
{
  "session_id": "reg-42",
  "top_interests": ["organic food", "export logistics"],
  "interest_matrix_percentages": { "Food": 50, "Logistics": 30, "Tech": 20 },
  "visit_purpose": "Looking for suppliers",
  "buying_stage": "Research",
  "key_topics_inquired": ["booths", "VIP passes"],
  "overall_summary": "Corporate buyer interested in organic suppliers..."
}
```

Flow: `ChatTranscriptService` builds transcript from `qa_messages` → `IntentAnalysisService` calls Gemini → result stored in `visitor_intents` table.

Requires: `GOOGLE_GEMINI_API_KEY` in `.env`.

---

## 7. Code Layer Map

```mermaid
flowchart LR
    subgraph HTTP
        C1["QaChatController"]
        C2["DialogflowToolController"]
        C3["AiIntentController"]
    end

    subgraph Services
        S1["QaChatService"]
        S2["AiConciergeService"]
        S3["IntentAnalysisService"]
        S4["DialogflowToolContextService"]
        S5["QaChatToolFallbackService"]
    end

    subgraph DAO
        D1["DialogflowCxDao"]
        D2["GoogleAuthDao"]
        D3["QaMessageDao"]
    end

    subgraph External
        E1["Dialogflow CX"]
        E2["Gemini API"]
    end

    C1 --> S1 --> S2 --> D1 --> D2 --> E1
    S1 --> D3
    S1 --> S5
    C2 --> S4
    C3 --> S3 --> E2
```

| Layer | Files |
|-------|-------|
| **Controller** | `QaChatController`, `DialogflowToolController`, `AiIntentController` |
| **Service** | `QaChatService`, `AiConciergeService`, `IntentAnalysisService`, `DialogflowToolContextService` |
| **DAO** | `DialogflowCxDao`, `GoogleAuthDao`, `QaMessageDao` |
| **Frontend** | `resources/js/qa-chat.js`, `resources/views/qa/chat.blade.php` |
| **Routes** | `routes/web.php`, `routes/api.php` |

---

## 8. One-line Summary

> Visitor sends a question in the browser → Laravel obtains a GCP token and calls **Dialogflow CX Playbook** via `detectIntent` → when data is needed, the Playbook calls **Laravel Tool API** → Laravel cleans up the answer (with local fallback if needed) and returns JSON → chat history is stored in **MySQL**.

---

## 9. Exporting diagrams

Mermaid blocks in this file can be rendered in GitHub/GitLab or exported via [Mermaid Live Editor](https://mermaid.live) (paste diagram → PNG/SVG export for slides).
