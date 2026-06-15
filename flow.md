# Agent Dialog — Project Flow

A Laravel event registration platform with AI-powered chat assistance and post-event interviews, backed by Google Dialogflow CX.

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────┐
│                    Laravel App                       │
│                                                     │
│  Public Routes          Admin Routes                │
│  ─────────────          ────────────                │
│  /register (GET/POST)   /admin/submissions          │
│  /register/thanks       /admin/submissions/{id}     │
│  /register/interview    /admin/events               │
│                         /admin/booths                │
│  API Routes              /admin/form-fields          │
│  ──────────                                         │
│  /api/chat/send         ┌──────────────────┐        │
│  /api/chat/interview    │  DialogflowService │       │
│  /api/chat/history      │  ┌──────────────┐ │       │
│                         │  │ Dialogflow CX │ │       │
│                         │  │  (Google API) │ │       │
│                         │  └──────────────┘ │       │
│                         └──────────────────┘        │
└─────────────────────────────────────────────────────┘
```

---

## Core Models

| Model | Table | Purpose |
|-------|-------|---------|
| `User` | users | Laravel auth (admin users) |
| `Event` | events | Events/expos (name, slug, dates, status) |
| `Booth` | booths | Booths within events |
| `FormField` | form_fields | Configurable registration form fields |
| `FormSubmission` | form_submissions | Submitted registration data (JSON `data` column) |
| `ChatMessage` | chat_messages | All AI chat messages (registration + interview) |

**Key relationships:**
- `FormSubmission` → has many `ChatMessage` (via `submission_id`)
- `Event` → has many `Booth`
- `FormField` is standalone — used to dynamically render the registration form

---

## User Flows

### 1. Admin Configuration Flow

```
Admin login
  │
  ├── /admin/events        → CRUD events (trade shows, expos, etc.)
  ├── /admin/booths        → CRUD booths within events
  ├── /admin/form-fields   → Configure registration form (field label, type, required, ordering, options)
  │                          Field types: text, email, tel, select, checkbox, textarea
  └── /admin/submissions   → View all registrations with interview transcripts
       └── /admin/submissions/{id}/interview
            ├── Left: Registrant profile (name, email, phone, company, location, preferences)
            │         + Pre-submit chat history (registration mode messages)
            └── Right: Interview transcript (interview mode messages, role-labeled)
```

### 2. Public Registration Flow

```
Visitor
  │
  └── GET /register
       │
       ├── Dynamic form rendered from FormField config
       │   (active + ordered fields from DB)
       │
       ├── [Sidebar] AI Chat Panel (registration mode)
       │   │  POST /api/chat/send → Dialogflow CX (registration agent)
       │   │  GET /api/chat/history/{sessionId}
       │   └── Helps visitors with form questions
       │
       └── POST /register
            │
            ├── Validated via StoreRegistrationRequest
            ├── FormSubmission created (data JSON, IP, user-agent)
            ├── latest_submission_id → session flash
            └── Redirect → GET /register/thanks
                 │
                 ├── Shows "Thanks — let's chat for a moment"
                 ├── Registration summary
                 └── "Start the interview" button
                      │
                      └── → /register/interview/{submissionId}
```

### 3. AI Interview Flow

```
Interview page: /register/interview/{submission}
  │
  ├── Left: Registration summary cards + "Start the interview" button
  │
  └── Right: Chat panel (interview mode)
       │
       ├── Greeting from AI: "Hi! Thanks again for joining us..."
       │
       ├── User types response → POST /api/chat/interview
       │   ├── Requires submission_id (prevents session bleed)
       │   ├── DialogflowService.chat(sessionId, message, context)
       │   │   ├── Persists user message → ChatMessage (role=user)
       │   │   ├── Calls Dialogflow CX (interview agent)
       │   │   ├── Extracts reply text, intent, confidence, citations
       │   │   ├── Persists assistant message → ChatMessage (role=assistant, metadata)
       │   │   └── Returns { content, session_id, citations, intent }
       │   └── JS updates chat UI with new messages
       │
       └── Conversation continues turn-by-turn until user stops
```

---

## Dialogflow CX Integration

### Architecture

```
DialogflowService
  │
  ├── DialogflowAgent (thin SessionsClient wrapper)
  │   └── Google\Cloud\Dialogflow\Cx\V3\Client\SessionsClient
  │
  ├── Two agent modes (separate CX agents):
  │   ├── registration → DIALOGFLOW_PROJECT_ID / DIALOGFLOW_AGENT_ID
  │   └── interview    → DIALOGFLOW_INTERVIEW_PROJECT_ID / INTERVIEW_AGENT_ID
  │
  └── Auth: Google Application Default Credentials (ADC)
      ├── GOOGLE_APPLICATION_CREDENTIALS env var → service account JSON
      └── Falls back to GCE metadata / gcloud ADC
```

### Chat Flow (per message)

```
User sends message
  │
  ├── 1. ChatMessage saved (role=user)
  │
  ├── 2. If not configured → stub reply + ChatMessage (role=assistant, metadata.stub=true)
  │
  ├── 3. If configured:
  │   ├── Build DetectIntentRequest
  │   │   ├── Session name: projects/{id}/locations/{loc}/agents/{agent}/sessions/{uuid}
  │   │   ├── QueryInput: TextInput with user message
  │   │   └── QueryParams: Timezone + context (form schema, mode, submission_id)
  │   │
  │   ├── Call detectIntent() → QueryResult
  │   ├── Extract: reply text, intent display name, match confidence, citations
  │   ├── ChatMessage saved (role=assistant, metadata)
  │   │   └── metadata: { intent, match_confidence, citations }
  │   └── Return structured response
  │
  └── Errors → RuntimeException → HTTP 502 JSON response
```

### Conversation Persistence

- **Session ID**: UUID, stored in browser `localStorage`, sent with every request
- **History endpoint**: `GET /api/chat/history/{sessionId}` reconstructs past messages on page reload
- **Messages table**: All turns persisted in `chat_messages` (session_id, submission_id, mode, role, content, metadata)

---

## Database Schema (Key Tables)

### form_fields
```
id, name, label, type (enum: text|email|tel|select|checkbox|textarea),
help_text, required, max_length, options (json), order, is_active, timestamps
```

### form_submissions
```
id, data (json), ip_address, user_agent, timestamps
```
- `data` stores the entire form response as flexible JSON

### chat_messages
```
id, session_id, submission_id (FK nullable), mode (registration|interview),
role (user|assistant|system), content (text), metadata (json), timestamps
```
- `metadata` stores intent, match_confidence, citations, stub flag

### events
```
id, name, slug, description, location, starts_at, ends_at,
status (draft|published|archived), timestamps
```

### booths
```
id, event_id (FK), name, description, location, status, timestamps
```

---

## Key Design Decisions

1. **Flexible form fields**: Registration form is not hard-coded — admins configure fields via `FormField` CRUD. The form renders dynamically based on active/ordered fields.

2. **Session-scoped AI chats**: Each browser session gets a unique UUID. Messages are tied to both `session_id` (for API reconstruction) and `submission_id` (for admin transcript view).

3. **Separate Dialogflow agents**: Registration Q&A and post-event interview use different CX agents, allowing independent tuning and separate Google Cloud projects.

4. **Graceful degradation**: If Dialogflow is not configured, the system returns descriptive error messages instead of crashing. All chat history is still persisted.

5. **Admin transcript view**: Combines registration chat (pre-submit) in sidebar with interview transcript (post-submit) in main area, both fetched as `ChatMessage` records filtered by mode.

---

## Route Map

| Method | Path | Controller | Purpose |
|--------|------|-----------|---------|
| GET | `/` | HomeController | Landing page |
| GET | `/register` | RegistrationController@show | Registration form |
| POST | `/register` | RegistrationController@store | Submit registration |
| GET | `/register/thanks` | RegistrationController@thanks | Post-submit thank you |
| GET | `/register/interview/{id}` | RegistrationController@interview | AI interview page |
| POST | `/api/chat/send` | ChatController@send | Registration chat message |
| POST | `/api/chat/interview` | ChatController@sendInterview | Interview chat message |
| GET | `/api/chat/history/{sessionId}` | ChatController@history | Reconstruct chat |
| GET | `/admin` | DashboardController | Admin dashboard |
| GET | `/admin/events` | EventController | Event CRUD |
| GET | `/admin/booths` | BoothController | Booth CRUD |
| GET | `/admin/form-fields` | FormFieldController | Form field CRUD |
| GET | `/admin/submissions` | SubmissionController@index | Submission list |
| GET | `/admin/submissions/{id}/interview` | SubmissionController@interview | Transcript detail |

---

## Frontend

- **Template Engine**: Laravel Blade
- **CSS**: Tailwind CSS v4 (via Vite)
- **JavaScript**: Vanilla JS chat client (`resources/js/chat.js`) — manages WebSocket-like polling, session ID in localStorage, message rendering
- **Layout**: Admin uses a sidebar layout (`admin.blade.php`), public uses a public nav layout

---

## Development

```bash
# Install
composer install
npm install

# Dev server
composer run dev     # runs Vite + Laravel

# Database
php artisan migrate --seed

# Tests
php artisan test --compact

# Code formatting
vendor/bin/pint --format agent
```
