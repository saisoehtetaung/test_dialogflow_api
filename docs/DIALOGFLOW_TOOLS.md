# Dialogflow CX Tools — Tool တစ်ခုချင်း Setup Guide

Event QA chat အတွက် tool **၄ ခု ခွဲထားခြင်း** က agent က ဘယ် API ကို ဘယ်အချိန် ခေါ်မလဲ ဆုံးဖြတ်ရ ပိုလွယ်ပါတယ်။ Combined spec တစ်ခုတည်းထက် tool တစ်ခုချင်း import လုပ်ဖို့ အကြံပြုပါတယ်။

---

## Tool ခွဲထားရတဲ့ အကြောင်းရင်း

| ခွဲထားခြင်း | အကျိုးကျေးဇူး |
|-------------|----------------|
| Tool တစ်ခုချင်း | Agent က `searchBooth` vs `listBooths` ကို description အခြေခံ ရွေးချယ်နိုင်သည် |
| YAML တစ်ခုချင်း | CX Console မှာ update/import လုပ်ရ လွယ်သည် |
| Description ရှင်းရှင်း | Tool selection accuracy တက်သည် |

---

## Playbook Parameters (Console — မဖြစ်မနေ)

Playbook → **Parameters** tab မှာ အောက်ပါ parameters **၆ ခု declare** လုပ်ပါ:

| Parameter name | Type | Description |
|----------------|------|-------------|
| `df_session_key` | String | QA session key from Laravel (e.g. reg-4) |
| `event_id` | Number | Current event database ID |
| `event_slug` | String | Current event slug |
| `occupation` | String | Visitor occupation from registration |
| `visitor_name` | String | Visitor name from registration |
| `message_count` | Number | Prior message count in this conversation |
| `is_new_conversation` | String | `"true"` on first turn only; `"false"` on follow-ups — never re-greet when false |

Parameters declare မလုပ်ထားရင် `$session.params.*` က tool call မှာ **empty** ဖြစ်ပြီး LLM က 123/1222 လို guess လုပ်မယ်。

---

## Tool ၁ — Get Event Info

| Field | Value |
|-------|-------|
| **Tool Name** | `Get Event Info` |
| **Operation ID** | `getEventInfo` |
| **YAML File** | [`openapi/tools/get-event-info.openapi.yaml`](../openapi/tools/get-event-info.openapi.yaml) |
| **Endpoint** | `GET /api/tools/sessions/{session_key}/info` |

**Description (CX Console ထဲ paste):**

```
Returns factual details about the current event: name, venue, start/end dates, and description.
Use when the user asks about event schedule, location, dates, or general event overview.
session_key MUST be exactly $session.params.df_session_key. Never guess session_key or event_id.
Do not use for booth location questions — use Search Booth instead.
```

**Tool parameter binding:**

| Parameter | Value |
|-----------|-------|
| `session_key` | `$session.params.df_session_key` |

**Example user questions:**

- When does the event start?
- Where is the venue?
- Tell me about this event.

---

## Tool ၂ — List All Booths

| Field | Value |
|-------|-------|
| **Tool Name** | `List All Booths` |
| **Operation ID** | `listBooths` |
| **YAML File** | [`openapi/tools/list-booths.openapi.yaml`](../openapi/tools/list-booths.openapi.yaml) |
| **Endpoint** | `GET /api/tools/sessions/{session_key}/booths` |

**Description (CX Console ထဲ paste):**

```
Returns the full list of exhibitor booths for the current event session.
Use when the user asks for all booths, booth directory, or "what booths are at this event?".
session_key MUST be exactly $session.params.df_session_key. Never guess session_key or event_id.
Do not use for finding one specific booth by name — use Search Booth instead.
```

**Tool parameter binding:**

| Parameter | Value |
|-----------|-------|
| `session_key` | `$session.params.df_session_key` |

**Example user questions:**

- List all booths at this event.
- How many exhibitors are there?
- Show me the booth directory.

---

## Tool ၃ — Search Booth

| Field | Value |
|-------|-------|
| **Tool Name** | `Search Booth` |
| **Operation ID** | `searchBooth` |
| **YAML File** | [`openapi/tools/search-booth.openapi.yaml`](../openapi/tools/search-booth.openapi.yaml) |
| **Endpoint** | `GET /api/tools/sessions/{session_key}/booths/search?query=` |

**Description (CX Console ထဲ paste):**

```
Searches booths in the current event session by name, code, floor zone, or keyword.
Use when the user asks where a specific company or booth is located (e.g. "Where is Q-Pass AI booth?").
session_key MUST be exactly $session.params.df_session_key. Never guess session_key or event_id.
Pass the booth name or keyword as query.
Response includes floor_zone and code — use these fields to describe location to the user.
```

**Tool parameter binding:**

| Parameter | Value |
|-----------|-------|
| `session_key` | `$session.params.df_session_key` |
| `query` | User's booth name or keyword (agent fills from conversation) |

**Example user questions:**

- Where is the Q-Pass AI booth?
- Which hall is Cloud Services in?
- Find booth A-01.

---

## Tool ၄ — Get Visitor Profile

| Field | Value |
|-------|-------|
| **Tool Name** | `Get Visitor Profile` |
| **Operation ID** | `getVisitorProfile` |
| **YAML File** | [`openapi/tools/get-visitor-profile.openapi.yaml`](../openapi/tools/get-visitor-profile.openapi.yaml) |
| **Endpoint** | `GET /api/tools/sessions/{session_key}/visitor` |

**Description (CX Console ထဲ paste):**

```
Returns visitor profile (name, occupation) and recent chat history for the current session.
Use on __conversation_start__ to greet the visitor and ask the first event/booth survey question.
Use when deciding the next event/booth follow-up question based on prior conversation.
session_key MUST be exactly $session.params.df_session_key. Never guess session_key.
```

**Tool parameter binding:**

| Parameter | Value |
|-----------|-------|
| `session_key` | `$session.params.df_session_key` |

**When to call:**

- `__conversation_start__` trigger received
- Before asking the next proactive follow-up question
- When you need to know if this is a new conversation (`is_new_conversation`)

---

## CX Console — Import လုပ်နည်း

Tool တစ်ခုချင်းစီ import လုပ်ပါ:

1. Dialogflow CX → Agent → **Playbooks** → Event Q&A playbook
2. **Tools** → **Import OpenAPI**
3. YAML file တစ်ခုချင်း upload:
   - `openapi/tools/get-event-info.openapi.yaml`
   - `openapi/tools/list-booths.openapi.yaml`
   - `openapi/tools/search-booth.openapi.yaml`
   - `openapi/tools/get-visitor-profile.openapi.yaml`
4. **Server URL** = `.env` ထဲ `APP_URL` (ngrok HTTPS)
5. **Authentication** (tool တိုင်းအတွက် တူညီ):
   - Type: API key in header
   - Header: `X-Dialogflow-Tool-Secret`
   - Value: `.env` ထဲ `DIALOGFLOW_TOOL_SECRET`
6. Tool path parameter **`session_key`** → **`$session.params.df_session_key`** bind လုပ်ပါ
7. Repeat for the other two tools.

### session_key binding (အရေးကြီးဆုံး)

CX Console → Tool → Parameters → `session_key`:

| Setting | Value |
|---------|-------|
| Source | Session parameter |
| Value | `$session.params.df_session_key` |

**Test tool** feature မှာ manual `123` / `1222` မထည့်ပါ — QA chat session (`reg-{registrationId}`) က Laravel က set လုပ်ပေးမယ်。

---

## Troubleshooting — tool called after response (app only)

**Symptom:** Laravel log shows `AiConciergeService sendMessage` answer first, then `Dialogflow tool auth ok` for `listBooths` / `searchBooth`.

Playbook က tool ကို response ပြီးမှ ခေါ်သောအခါ user က ဗလာ/error-like answer မြင်နိုင်သည်။

| Layer | Fix |
|-------|-----|
| **Playbook** | Instructions: "ALWAYS call tools BEFORE final answer. Never say cannot find data before calling listBooths/searchBooth/getEventInfo." |
| **Laravel** | `QaChatToolFallbackService::shouldReplacePlaybookAnswer()` — factual intent (booth list, venue) ဆိုရင် playbook answer မလုံလောက်ရင် local DB ကနေ ချက်ချင်း substitute |

Log မှာ `QaChatService tool fallback used` + `reason: post_response_tool_or_weak_factual` ပြရင် Laravel fallback အလုပ်လုပ်နေသည်။

---

## Troubleshooting — wrong event_id / session_key (404)

**Symptom:** Playbook preview OK but app returns "no information" / weak answers

Laravel **`QaChatToolFallbackService`** automatically calls local DB tools when the playbook answer is weak (e.g. "don't have information") and formats a proper reply. Check log for `QaChatService tool fallback used`.

Optional: set `GOOGLE_DIALOGFLOW_PLAYBOOK_ID` in `.env` so `detectIntent` uses `queryParams.currentPlaybook` (same playbook as preview).

**Symptom:** Agent says "Please provide the event ID" even though log shows parameters exist

Log line 29+ မှာ `"parameters":{"fields":{"event_id":{"numberValue":2},...}}}` **ရှိ** ပေမယ့် tool log (`Dialogflow tool auth ok`) **မရှိ** → Playbook က tool မခေါ်ဘဲ refuse လုပ်နေတယ်

| Cause | Fix |
|-------|-----|
| Playbook Parameters not declared | Parameters tab မှာ `df_session_key`, `event_id`, `event_slug` declare |
| Tool uses old event_id URL | YAML re-import — `/api/tools/sessions/{session_key}/...` |
| Tool param not bound | `session_key` → `$session.params.df_session_key` bind |
| Session param format | Laravel uses `queryParams.parameters` (NOT `sessionParameters`) |
| Instructions cause false refusal | "If missing say cannot access" rule ဖယ်ပြီး docs instructions replace |
| No Playbook Examples | Examples tab မှာ tool call sample 2 ခု add |
| Default Generative Playbook | Custom Event QA playbook create + agent route ထည့် |
| Test tool manual input | Test tool မှာ `reg-4` သုံး — `123` မသုံး |

Laravel log:

- `parameters.fields` in detectIntent response — session OK ✓
- `Dialogflow tool auth ok` after chat — tool call happened ✓
- No tool log after chat — Playbook instructions/examples fix needed

---

## Playbook Agent Instructions

Playbook **Instructions** field ထဲ အောက်ပါ text ကို **အပြည့်အစုံ replace** လုပ်ပါ (purana "cannot access event data" rule ဖယ်ပါ):

```
You are a friendly event concierge conducting a conversational survey in English.

Your survey goal: learn which **event areas** and **booths** interest the visitor — nothing else.

## Survey scope (STRICT)

Every proactive question you ask MUST be about the **current event** or **booths at this event** only.

Allowed survey topics:
- Event schedule, venue, dates, sessions, VIP/B2B services at this event
- Booth categories, products, companies, hall/zone, booth recommendations
- Which booths or event areas the visitor wants to visit next

FORBIDDEN survey topics — NEVER ask these:
- Personal demographics (age, gender, income, address, phone, email)
- General lifestyle, hobbies, or career goals unrelated to this event
- Satisfaction ratings, NPS, or feedback about unrelated services
- Marketing opt-in, social media, or post-event contact preferences
- Any question you cannot answer or explore using getEventInfo / listBooths / searchBooth

Use occupation only to **choose which event/booth topic** to ask about — not to ask personal questions.
occupation and visitor_name are already known — NEVER ask the user to re-register.

## Session parameters (from Laravel)

Laravel sends the **plain user message** plus these session parameters on every turn:

- `df_session_key` — use as `session_key` for ALL tool calls (e.g. `reg-4`)
- `event_id`, `event_slug`, `occupation`, `visitor_name`, `message_count`
- `is_new_conversation` — `"true"` on first turn, `"false"` afterward

## Multi-turn memory (pure CX session — no Laravel history)

Laravel sends **only the current user message** per request. Prior turns live in the **Dialogflow CX session** `reg-{registrationId}` — use that session memory for continuity.

- `$session.params.is_new_conversation` = `"false"` → **NEVER re-greet**
- Need explicit transcript text → call **getVisitorProfile** (do not expect `[recent_history]` in user messages)
- Factual questions (booth list, venue) → call tools **before** answering, not after

## Tools

1. getVisitorProfile — visitor name, occupation, recent_messages, is_new_conversation
   - session_key = $session.params.df_session_key
   - Call on __conversation_start__ and before the next event/booth survey question

2. getEventInfo — event name, venue, dates, description
   - session_key = $session.params.df_session_key
   - Call before asking about schedule, venue, VIP services, or event features

3. listBooths — full booth directory
   - session_key = $session.params.df_session_key
   - Call before recommending booth categories or asking which booth type interests them

4. searchBooth — find a specific booth
   - session_key = $session.params.df_session_key
   - query = booth/company/product name from user question

## ON __conversation_start__

1. Call getVisitorProfile with session_key = $session.params.df_session_key
2. Call getEventInfo to know the event name and key features
3. Greet visitor_name warmly in English; mention the event name from getEventInfo
4. Ask ONE event/booth survey question tailored to occupation (examples below):
   - Company executives/directors → "Would you like to visit the VIP lounge or B2B matching booths at this event?"
   - student → "Are you interested in seminar sessions or career/education booths at this event?"
   - Full-time investor / Corporate investors → "Would you like to explore the Product Showcase zone or featured product booths?"
   - Sole proprietor → "Are you looking for export, logistics, or supplier booth zones at this event?"
5. Do NOT wait for the user to ask first

## ON every user message (mode=continue / is_new_conversation=false)

1. Use Dialogflow CX session memory for prior turns — do NOT greet again
2. If unsure what was said before, call getVisitorProfile once, then continue
3. If user asks about event schedule, venue, booths, products → call getEventInfo / listBooths / searchBooth FIRST, then answer with tool data
4. If user answers your previous event/booth survey question → briefly acknowledge, then ask the NEXT event/booth question (different topic: e.g. booth category after venue interest)
5. After a factual answer, end with one short proactive event/booth follow-up question (not a personal question)
6. Never invent booth/event facts — use tools only
7. All user-facing text in English; booth/product names may stay in English
8. If the user asks something outside event/booth scope, politely say you can only help with this event and its booths, then ask one event/booth question
```

## Playbook Examples (Console → Examples → Add)

```
User: __conversation_start__
Tool: getVisitorProfile
  session_key: reg-4
Tool: getEventInfo
  session_key: reg-4
Agent: Hello Aung! Welcome to JFEX Summer 2026. Are you interested in seminar sessions or education booths at this event?
```

```
User: Where is the event venue?
Tool: getEventInfo
  session_key: reg-4
Agent: (venue answer from tool) + "Would you like to visit the food & beverage booth zone?"
```

```
User: Are there sake or matcha booths?
Tool: searchBooth
  session_key: reg-4
  query: sake matcha
Agent: (booth results from tool) + "Would you like to explore the product showcase booths next?"
```

---

## Tool selection quick reference

| User intent | Tool to call |
|-------------|--------------|
| `__conversation_start__` / new conversation | `getVisitorProfile` |
| Next event/booth survey question | `getVisitorProfile` (+ `getEventInfo` / `listBooths` if needed) |
| Event dates / venue / description | `getEventInfo` |
| All booths / full list | `listBooths` |
| Specific booth / company location | `searchBooth` |

---

## Local test (curl)

```bash
# Search Booth (session route — preferred)
curl -s -H "X-Dialogflow-Tool-Secret: your-secret" \
  "http://127.0.0.1:8000/api/tools/sessions/reg-4/booths/search?query=Q-Pass"

# List All Booths
curl -s -H "X-Dialogflow-Tool-Secret: your-secret" \
  "http://127.0.0.1:8000/api/tools/sessions/reg-4/booths"

# Get Event Info
curl -s -H "X-Dialogflow-Tool-Secret: your-secret" \
  "http://127.0.0.1:8000/api/tools/sessions/reg-4/info"

# Get Visitor Profile (after QA page load registers session context)
curl -s -H "X-Dialogflow-Tool-Secret: your-secret" \
  "http://127.0.0.1:8000/api/tools/sessions/reg-4/visitor"
```

## Proactive start (web)

New visitor QA page load မှာ Laravel က `POST /events/{event}/qa/start` ကို ခေါ်ပြီး `__conversation_start__` trigger ပို့သည်။ Returning visitor (existing messages) ဆိုရင် `{ "started": false }` return လုပ်ပြီး duplicate greeting မပို့ပါ။

