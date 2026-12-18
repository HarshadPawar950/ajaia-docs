# Ajaia Docs — lightweight collaborative document editor

A small full-stack document editor inspired by Google Docs, built in a 4-hour timebox.

**Live demo:** https://ajaia-docs-9ywp.onrender.com (free tier — first load after idle can take ~50 s to wake up)

## Demo accounts (password for all: `password`)

| User | Email | What to try |
|---|---|---|
| Alice Owner | `alice@demo.test` | Owns "Welcome — shared with Bob" and a private draft. Share docs, revoke access. |
| Bob Reviewer | `bob@demo.test` | Sees Alice's doc under **Shared with me**; can edit it, cannot reshare/delete. |
| Carol Guest | `carol@demo.test` | Has nothing shared; opening Alice's doc URL returns **403**. |

## What works (end to end)

- **Documents:** create, rename (title field), edit, autosave (1.2 s debounce) + manual Save / Ctrl+S, reopen.
- **Rich text:** bold, italic, underline, headings H1–H3, numbered and bulleted lists (Quill 2 editor).
- **File upload:** import a **.txt or .md** file (≤ 1 MB) → becomes a new editable document. Markdown headings, bold, lists etc. are converted. Other types are rejected with a clear message (also stated in the UI).
- **Sharing:** owner shares by email with another user, sees the collaborator list, can revoke. Dashboard separates **My documents** vs **Shared with me**; editor shows "Owner: … / Shared with you".
- **Access control:** only owner + collaborators can open/save a doc; only the owner can share, revoke or delete.
- **Persistence:** SQLite. Formatting is stored as sanitised HTML; sharing in a `document_user` pivot table.
- **Safety:** server-side allow-list HTML sanitiser (stored XSS protection), CSRF, validation (title required ≤ 200 chars, content size cap, upload type/size), login throttling.
- **Tests:** 10 feature tests covering access control, sharing, formatting persistence, XSS sanitisation and upload.

## Intentionally out of scope (see ARCHITECTURE.md)

Real-time co-editing / presence, comments, version history, .docx import, registration/password reset, granular roles (viewer vs editor).

## Run locally

Requirements: PHP 8.2+ (with `pdo_sqlite`), Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # Windows: type nul > database\database.sqlite
php artisan migrate --seed
php artisan serve                   # http://127.0.0.1:8000
```

No Node/npm build is needed — the UI is Blade + Quill from a CDN.

## Run tests

```bash
php artisan test
```

## Deployment

Deployed to **Render** (free web service) from this repo using the included `Dockerfile`
(`docker/start.sh` runs migrations + idempotent seed, caches config, starts the server).
Note: the free tier uses an ephemeral disk, so the SQLite data resets when the service restarts/redeploys;
demo users and sample docs are re-seeded automatically. For production I'd use managed Postgres.

## Project map

- `app/Http/Controllers/DocumentController.php` — list, create, import, edit, autosave, delete
- `app/Http/Controllers/ShareController.php` — grant / revoke access (owner only)
- `app/Support/HtmlSanitizer.php` — allow-list sanitiser for editor HTML
- `app/Support/DocumentImporter.php` — .txt / .md → sanitised HTML
- `resources/views/documents/edit.blade.php` — editor UI + autosave logic
- `tests/Feature/DocumentAccessTest.php` — automated tests
