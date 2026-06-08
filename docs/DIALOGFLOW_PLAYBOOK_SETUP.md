# Dialogflow CX Playbook Setup

Event QA chat uses **Playbook + OpenAPI Tools** with **pure CX session memory** (`reg-{registrationId}`). Laravel sends only the current user message and session parameters — no conversation history in the request body.

**Full tool guide:** [`DIALOGFLOW_TOOLS.md`](DIALOGFLOW_TOOLS.md)

## Prerequisites

- Dialogflow CX agent with a **custom** Event Q&A Playbook (avoid default `00000000-0000-0000-0000-000000000000` only)
- GCP credentials for Laravel (`GOOGLE_CLOUD_PROJECT_ID`, ADC)
- Public HTTPS URL for tool endpoints (ngrok for local dev)

## 1. Laravel environment

```env
APP_URL=https://your-ngrok-url.ngrok.io
DIALOGFLOW_TOOL_SECRET=your-random-secret
GOOGLE_DIALOGFLOW_AGENT_ID=your-cx-agent-uuid
GOOGLE_DIALOGFLOW_PLAYBOOK_ID=your-playbook-uuid
GOOGLE_DIALOGFLOW_TIMEOUT_SECONDS=90
```

```bash
php artisan serve
ngrok http 8000
```

Set `APP_URL` and each OpenAPI YAML `servers.url` to the ngrok HTTPS URL.

## 2. Playbook Parameters (required)

Declare in Playbook → **Parameters**:

| Parameter | Type |
|-----------|------|
| `df_session_key` | String |
| `event_id` | Number |
| `event_slug` | String |
| `occupation` | String |
| `visitor_name` | String |
| `message_count` | Number |
| `is_new_conversation` | String |

## 3. Import OpenAPI tools

Import each YAML from [`openapi/tools/`](../openapi/tools/):

| Tool | YAML |
|------|------|
| Get Event Info | `get-event-info.openapi.yaml` |
| List All Booths | `list-booths.openapi.yaml` |
| Search Booth | `search-booth.openapi.yaml` |
| Get Visitor Profile | `get-visitor-profile.openapi.yaml` |

Per tool:

1. CX Console → Playbooks → your Event Q&A playbook → **Tools** → **Import OpenAPI**
2. Server URL = `APP_URL` (HTTPS)
3. Auth: header `X-Dialogflow-Tool-Secret` = `DIALOGFLOW_TOOL_SECRET`
4. Bind `session_key` → `$session.params.df_session_key`

## 4. Playbook instructions

Copy from [`DIALOGFLOW_TOOLS.md` → Playbook Agent Instructions](DIALOGFLOW_TOOLS.md#playbook-agent-instructions).

Add **Examples** (at least 3) from the same doc — examples strongly affect tool-call timing.

Route the agent to this playbook (Agent → Routes) or set `GOOGLE_DIALOGFLOW_PLAYBOOK_ID` in `.env`.

## 5. Test multi-turn (CX Console)

Use a **fixed session ID** matching Laravel, e.g. `reg-4`:

1. **Turn 1:** `__conversation_start__` (session `reg-4`, set playbook params: occupation=student, visitor_name=Test)
   - Expect: `getVisitorProfile` + `getEventInfo` + English greeting + **one event/booth survey question**
2. **Turn 2 (same session):** `Yes, I'm interested in seminar booths`
   - Expect: **no re-greeting**, next **event/booth** follow-up question
3. **Turn 3 (same session):** `booth list`
   - Expect: `listBooths` **before** answer, booth list in English + short event/booth follow-up

If turn 2/3 re-greets → fix playbook instructions/examples, not Laravel.

## 6. Test via Laravel app

1. Register → open `/events/{slug}/qa`
2. Proactive greeting appears (`POST /qa/start`)
3. Reply and ask `booth list` — check `storage/logs/laravel.log`:
   - `Dialogflow tool auth ok` for `listBooths` **before** or with the answer
   - No `[recent_history]` in `queryResult.text`

### Tool API (curl)

```bash
curl -s -H "X-Dialogflow-Tool-Secret: your-secret" \
  "http://127.0.0.1:8000/api/tools/sessions/reg-4/visitor"

curl -s -H "X-Dialogflow-Tool-Secret: your-secret" \
  "http://127.0.0.1:8000/api/tools/sessions/reg-4/booths"
```

## Tool endpoints (session-key routes)

| Method | Path |
|--------|------|
| GET | `/api/tools/sessions/{session_key}/info` |
| GET | `/api/tools/sessions/{session_key}/booths` |
| GET | `/api/tools/sessions/{session_key}/booths/search?query=` |
| GET | `/api/tools/sessions/{session_key}/visitor` |

All require `X-Dialogflow-Tool-Secret`.
