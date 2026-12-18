# AI-native workflow note

## Tools used
- **Claude (Claude Code, in the terminal + browser)** — planning, code generation, running tests, browser checks, deployment steps.
- Laravel's own tooling (artisan, PHPUnit) and GitHub CLI for verification and shipping.

## How I worked with AI
1. **Decomposition first.** I gave the brief to Claude and asked for a scoped plan + timeline for 4 hours. I chose the stack (Laravel, which I use daily) and approved the scope cuts (no real-time, no .docx, seeded users) before any code was written.
2. **Generate in slices, verify each slice.** Migrations/models → controllers/routes → views → tests → Dockerfile. After each slice: run the test suite and click through the app.
3. **Tests as the contract.** The feature tests (access control, sharing, XSS sanitising, upload, validation) were written alongside the code and run after every change (10/10 passing).

## Where AI materially sped me up
- Scaffolding controllers, routes, Blade views and the Quill autosave logic (~1 hour of typing saved).
- Writing a broad feature-test suite quickly, including security cases I might have skipped under time pressure.
- Docker + Render setup (start script, trusted proxies for HTTPS).

## What I changed or rejected
- **Rejected:** Laravel's default example tests — they asserted `/` returns 200, but our `/` correctly redirects to login. Removed rather than "fixing" the test to pass.
- **Changed — UX bug found during manual testing:** the editor only accepted clicks on existing lines; clicking the empty page area did nothing. Fixed by giving `.ql-editor` the full min-height.
- **Changed — 403 UX:** the default bare "403 Forbidden" page was confusing for a shared-link user; added a friendly "No access — ask the owner to share it" page.
- **Rejected for security:** storing raw editor HTML. Required server-side allow-list sanitising before save, and added an XSS test (`<script>`, `onerror`, `javascript:` links).
- **Rejected for scope:** a suggestion-level idea of real-time collaboration and .docx import — not achievable well in the timebox; documented as next steps instead.
- **Deployment decision:** did not paste a secret APP_KEY into the hosting dashboard; the container generates one at boot (trade-off: sessions reset on restart — fine for a demo).

## How I verified correctness, UX and reliability
- **Automated:** `php artisan test` — 10 feature tests / 39 assertions, all green before each commit.
- **Manual, as each persona:** Alice (owner: create, format, autosave, reload → content and lists persist), Bob (sees doc under *Shared with me*, can edit, sharing controls hidden), Carol (gets 403 on Alice's doc), Markdown upload → heading/bold/list preserved.
- **Security review:** every document route checks access server-side (not just hidden buttons); CSRF on all forms; login throttled; uploads limited by extension and size.
- **Deployed build checked** on the live URL with the same persona walkthrough.
