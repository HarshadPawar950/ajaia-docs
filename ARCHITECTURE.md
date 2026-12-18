# Architecture note

## Goal for the timebox
Ship one coherent, testable product slice — *create → format → save → share → reopen* — that works
end to end on a live URL, rather than a wide but shallow Google Docs clone.

## Stack and why
| Layer | Choice | Why |
|---|---|---|
| Backend | **Laravel 13 (PHP 8.3)** | The framework I ship with daily → fastest path to auth, validation, CSRF, tests. |
| Frontend | **Blade + Quill 2 (CDN)** | Quill gives a mature rich-text editor (bold/italic/underline/headings/lists) with no Node build step, so deploy stays simple. |
| Storage | **SQLite** | Zero-config, file-based, enough for a demo; schema is portable to Postgres. |
| Hosting | **Render (free, Docker)** | Free, deploys from GitHub, HTTPS out of the box. |

## Data model
```
users            (id, name, email, password)
documents        (id, owner_id → users, title, content [sanitised HTML], timestamps)
document_user    (document_id, user_id)  -- sharing / collaborators, unique pair
```
- **Ownership** is a column (`owner_id`), **sharing** is a pivot. "My documents" = `owner_id = me`; "Shared with me" = pivot rows for me.
- **Formatting** is stored as HTML (Quill's native output) after server-side sanitising. I chose HTML over Quill Delta JSON because it is readable, portable (export/search later) and easy to render.

## Request flow
- `GET /documents` — dashboard split into owned vs shared.
- `GET /documents/{id}` — editor; access check: owner **or** collaborator, else 403.
- `PUT /documents/{id}` (JSON) — autosave: debounced 1.2 s in the browser, plus manual Save and Ctrl+S; shows Saving / Saved / error + retry; warns before leaving with unsaved changes.
- `POST /documents/import` — `.txt`/`.md` (≤ 1 MB) → new document. Markdown is converted with CommonMark (`html_input: strip`), then sanitised.
- `POST|DELETE /documents/{id}/shares` — owner-only grant / revoke by email.

## Key decisions & trade-offs
1. **Access rules live in the model** (`canBeAccessedBy`, `isOwnedBy`) and are enforced in every controller action. Collaborators can **edit** but cannot reshare or delete — one simple, clearly-stated role instead of a half-built permission matrix.
2. **Security on stored rich text:** an allow-list sanitiser (`App\Support\HtmlSanitizer`, DOMDocument based) strips scripts, event handlers, styles and unknown tags before anything is stored. In production I would swap in a maintained library (HTML Purifier).
3. **Last-write-wins saving.** No real-time merge. Acceptable for a small team demo; the next step would be Yjs/CRDT or at least an `updated_at` conflict check.
4. **Seeded demo users + simple login** instead of registration/password reset — keeps scope on the document workflow while still proving real per-user access control.
5. **Upload = import as new document.** It is the most product-relevant behaviour (bring existing notes in). `.docx` was cut: it needs a heavier parser and a lossy conversion story.
6. **Free hosting trade-off:** Render free tier has an ephemeral disk, so SQLite data resets on restart/redeploy (demo data is re-seeded automatically) and the first request after idle takes ~50 s. For production: managed Postgres + persistent storage.

## Deliberately not built (and what I'd do next with 2–4 more hours)
1. Version history (store snapshots on save; restore UI).
2. Conflict protection: reject saves when the client's `updated_at` is stale and prompt to reload.
3. Viewer vs editor roles on shares.
4. Export to Markdown/PDF.
5. Real-time presence indicators (Laravel Reverb / websockets).
