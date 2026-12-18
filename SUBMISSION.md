# Submission — Harshad Pawar · Ajaia AI-Native Full Stack Developer Assignment

## Links
- **Live app:** https://ajaia-docs-9ywp.onrender.com (free tier: allow ~50 s for the first load after idle)
- **Source (GitHub):** https://github.com/HarshadPawar950/ajaia-docs
- **Walkthrough video:** see `VIDEO_URL.txt`

## Test accounts (password for all: `password`)
- `alice@demo.test` — owner of a doc shared with Bob + a private draft
- `bob@demo.test` — collaborator (sees "Shared with me")
- `carol@demo.test` — no access (demonstrates 403)

## What's in this folder
| Item | Description |
|---|---|
| `docs-app/` | Full source code (Laravel 13 + SQLite + Quill 2) |
| `docs-app/README.md` | Local setup, run & test instructions, features, scope |
| `docs-app/ARCHITECTURE.md` | Architecture note: stack, data model, decisions, trade-offs, next steps |
| `docs-app/AI_WORKFLOW.md` | AI tools used, where they helped, what I changed/rejected, how I verified |
| `docs-app/tests/Feature/DocumentAccessTest.php` | 10 automated feature tests |
| `docs-app/Dockerfile`, `docker/start.sh` | Deployment (Render, Docker) |
| `SUBMISSION.md` | This file |
| `VIDEO_URL.txt` | Walkthrough video link |
| `screenshots/` | Screenshots of the main flows |

## Status
**Working end to end:** create / rename / edit / autosave / reopen; bold, italic, underline, H1–H3, bulleted & numbered lists; .txt/.md upload → new document; owner-based sharing with grant/revoke; "My documents" vs "Shared with me"; server-side access control (403); persistence in SQLite; HTML sanitisation; 10 passing tests; live deployment.

**Incomplete / intentionally out of scope:** real-time co-editing & presence, comments, version history, .docx import, viewer-vs-editor roles, registration/password reset. Free-tier hosting resets data on restart (demo data re-seeds).

**Next 2–4 hours:** version history (snapshots + restore), stale-save conflict detection, viewer/editor roles, Markdown/PDF export, Postgres + persistent storage.
