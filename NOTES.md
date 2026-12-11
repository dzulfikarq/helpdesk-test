# Implementation Notes — Ticket Attachments

## Source of truth and scope

`SOAL.md` governs this change. Session date: 2026-12-11; maximum effective work budget is three hours. Effective time was not independently tracked; test output and Git commits provide observed timestamps, not an invented work log. Preserve Laravel 13, Nuxt 4, TypeScript, Sanctum, SQLite, demo data, existing tests, and Git history. No dependency changes, redesign, ZIP, or dependency cleanup.

## Discovery and baseline

- Initial `git status --short` was empty. History contained `04d36d9 chore: initial starter` only.
- Backend uses versioned API controllers, FormRequests, resources, Eloquent relationships, automatically discovered policies, Sanctum Bearer tokens, PHPUnit `RefreshDatabase`, and in-memory SQLite.
- `TicketPolicy::view` permits owner and staff. Existing ticket detail did not invoke this policy; adding confidential attachments requires fixing this entry point too.
- Ticket list currently returns an unpaginated collection ordered by creation time/id, despite README documenting pagination and sort parameters. Preserve actual behavior rather than expand this task.
- Existing resources perform lazy reporter/assignee loading and comment-count queries. Eager loading/counts will be applied to the touched list/detail queries.
- Initial discovery found comment controller lacked policy/validation and detail rendered comment HTML. Independent review later confirmed exploitable authorization and stored-XSS issues; targeted fixes are recorded below.
- Frontend uses `useApi()` (`$fetch`, JSON Accept, Bearer header, 401 handling), Nuxt auto-imports, Indonesian labels, existing card/form/table styles, Vitest with Nuxt test-utils.
- Existing local disk is private but enables signed serving. Attachments will use a separate private disk with no serving route, independent of `FILESYSTEM_DISK`.
- Compose bind-mounts `./backend:/app`, including SQLite and `storage`; attachment files therefore survive container recreation with the same checkout. Container already configures PHP upload/post limits to 10M/12M.
- Initial commands failed before tests ran: backend missing `vendor/autoload.php`; frontend missing `vitest`.
- Native default PHP is 8.2.6. Existing PHP 8.4.15 used with process-local `PATH` and temporary `PHP_INI_SCAN_DIR` to correct extension directory and enable SQLite. No global PHP configuration changed.
- Composer initially failed with GitHub authentication and shared-cache ownership errors. Installation succeeded using temporary isolated `COMPOSER_HOME` and `COMPOSER_CACHE_DIR`; no credentials or global Git safety exceptions added.
- `npm ci` succeeded; installed Node 22.22.1 is below locked Nuxt engine requirement 22.22.3. npm reported 13 moderate advisories. No dependency updates made.
- Baseline `php artisan test`: **17 passed, 43 assertions**, 1353 ms.
- Baseline `npm test`: **2 files passed, 10 tests passed**, 3.39 s.

## Technical decisions

- New attachment table records parent ticket/uploader, original name, opaque unique storage path, detected MIME, byte size, timestamps. Foreign keys follow existing cascade convention; indexes support ticket lookup and uploader FK.
- Dedicated `attachments` disk under `storage/app/private/attachments`, no public/signed URL. Framework-generated unique filenames never use client filename as storage path. Resources explicitly whitelist public metadata.
- Reuse parent ticket `view` policy for upload/list/download/detail; upload is allowed regardless of ticket status.
- Security review found existing profile mass assignment could promote a regular user to staff, bypassing attachment confidentiality; profile update now persists only validated `name`. Existing interpolated search SQL could bypass visibility and reveal other tickets/counts; switched to bound `where` without changing search behavior. Both changes have dedicated attachment regression tests and live HTTP checks.
- Interpret 5 MB as **5 MiB (5 × 1024 × 1024 = 5,242,880 bytes)**, Laravel `max:5120` in KiB. Validate actual detected MIME using Laravel file rules plus allowed filename extensions. Client MIME alone is never trusted.
- Reject control characters and filenames longer than 255 characters before storage, protecting download headers and keeping metadata within the schema's declared name length. Ordinary Unicode filenames remain unchanged; framework disposition includes RFC 5987 UTF-8 name and ASCII fallback.
- Store file before metadata; on database failure roll back transaction and delete stored file. Return generic storage errors rather than exposing filesystem paths. Process termination between filesystem/database operations remains a documented cross-system atomicity limit.
- Authenticated download streams bytes with original filename, attachment disposition, private/no-store caching, and `nosniff`; missing file returns 404 after authorization.
- Frontend upload uses FormData with field `file`, no manual Content-Type; download uses existing authenticated API with blob response and a temporary object URL, never token in URL.

## Run and test

Follow README for native or Compose startup. Existing databases need `cd backend` then `php artisan migrate` (never `migrate:fresh`). Run backend `php artisan test` and `vendor/bin/pint --test`; frontend `npm test`, `npm run lint`, `npm run typecheck`.

Local Windows validation uses PHP 8.4.15 in `C:\laragon\bin\php\php-8.4.15-Win32-vs17-x64` and temporary INI in `%LOCALAPPDATA%\Temp\opencode\helpdesk-php`. This is environment-specific, not a project runtime dependency.

## Verification results

- Backend implementation check: `php artisan test` **40 passed, 221 assertions**, 2205 ms (17 existing + 23 attachment cases). `php vendor/bin/pint --dirty` and `php vendor/bin/pint --test` passed.
- Initial new-test run found two failures and one error: fake file MIME override tested fake detector behavior rather than client MIME; temporary image lifetime was too short; Unicode download assertion inspected ASCII fallback rather than RFC 5987 original filename. New tests corrected to use real UploadedFile with spoofed client MIME, retained temp-file reference, and encoded filename header assertion. No existing assertions were weakened; subsequent independent security review added regression cases to existing suites.
- Baseline frontend lint: zero errors, one pre-existing `vue/no-v-html` warning; typecheck passed.
- Frontend implementation check: `npm test` **4 files passed, 19 tests passed**, 4.78 s (10 existing + 9 new). `npm run typecheck` passed. Lint has no errors and the same pre-existing `vue/no-v-html` warning.
- Page integration test exposed a real Nuxt 4 shallow-ref issue: pushing into nested `useAsyncData` response did not update rendered attachments. Detail upload handler now replaces the response object immutably; integration test verifies immediate rendering without another API request.
- New frontend test iterations corrected FormData identity assertion (platform may clone File) and incomplete route mock needed by NuxtLink. Existing tests untouched.
- Pre-fix independent-review regression run: **7 backend failures** demonstrated missing admin/staff/comment authorization and unvalidated empty comments (including a 500); frontend XSS test demonstrated `v-html` interpreted stored HTML. These failures preceded fixes; tests were retained.
- Independent-review targeted backend suites passed after policy fixes. Final `php artisan test`: **54 passed, 284 assertions**, 3480 ms; includes role escalation, admin list/role, ticket management, comment authorization/validation/XSS, and prior authorized attachment upload/list/download cases. Pint dirty and full `pint --test` passed.
- Final `npm test`: **4 files passed, 20 tests passed**, 5.99 s. Regression verifies comment markup remains escaped plain text and newline preserved via `.pre-wrap`. `npm run lint` and `npm run typecheck` passed.
- Final `npm run build`: production build passed in 11.9 s, Nuxt 4.7.1/Nitro 2.14.0/Vite 8.4.1/Vue 3.5.47. Toolchain printed existing `css.devSourcemap` deprecation warnings.
- First lint run after XSS fix caught two template formatting errors; corrected formatting and reran full frontend suite, lint, typecheck, build successfully.
- SQLite `php artisan migrate --force --seed` ran all seven migrations successfully. There was no existing SQLite file; first-run seed created demo data. No existing database was replaced. `php artisan migrate:status` reported all seven migrations `Ran`.
- Native HTTP smoke used PHP server on `127.0.0.1:18000` and production frontend on `127.0.0.1:13000`. Command: `node "%LOCALAPPDATA%\Temp\opencode\helpdesk-http-smoke.mjs"`. Result: **48 checks passed**, including demo logins, owner/agent/admin upload and binary download, other-user 403 and anonymous 401 on all attachment entry points/detail, list/detail/count consistency, MIME spoof rejection, missing file rejection, actual 5,242,880-byte upload accepted and 5,242,881-byte upload rejected, production SPA HTTP 200.
- First HTTP smoke reached all attachment assertions but failed its extra logout cleanup assertion: existing `/auth/logout` returned 404. Removed that out-of-scope assertion from temporary smoke script and reran successfully. Existing route/controller mismatch remains a limitation; no unrelated auth changes made.
- Real Chrome headless smoke, using built-in Chrome DevTools Protocol (no new package), ran against production frontend and real backend: demo login, ticket list/detail, real PDF upload with immediate UI update, real binary download with Unicode filename, invalid TXT error, return to list showing **count 10 → 11**, no uncaught app JavaScript exceptions, Bearer header present, browser-generated multipart boundary, no token URL parameter. Command: `node "%LOCALAPPDATA%\Temp\opencode\helpdesk-browser-smoke.mjs"`. Final output: `BROWSER SMOKE PASS`.
- Browser harness iterations initially failed on case-sensitive network-header lookup and exact root-link selector; fixed temporary harness, not application code. Test-created files were retained as demo attachments; two HTTP runs and three browser uploads created 11 attachments on ticket #12.
- Initial server startup attempted a .NET API unavailable in Windows PowerShell; restarted using `RandomNumberGenerator.Create()` with process-only key. No app key or token committed.
- Native server was stopped and restarted. `node "%LOCALAPPDATA%\Temp\opencode\helpdesk-persistence-check.mjs"` returned `PERSISTENCE PASS`: attachment #7 bytes unchanged; ticket #12 still has 11 attachments. This verifies native restart, not container restart.
- `node "%LOCALAPPDATA%\Temp\opencode\helpdesk-security-check.mjs"` returned `HTTP SECURITY PASS`: malicious profile role/id fields ignored, demo user's name unchanged, SQL search payload treated literally without cross-ticket data.
- `php "%LOCALAPPDATA%\Temp\opencode\helpdesk-data-check.php"` returned `DEMO DATA PASS`: **6 users, 36 tickets, 67 comments, 11 attachments**; all six documented demo accounts present; every stored binary exists and byte size matches metadata.
- `git diff --check` passed. Existing tests gained additive regression coverage; no assertion was removed or weakened. `backend/composer.lock` and `frontend/package-lock.json` remain unchanged.

## Independent GitHub review fixes (checkpoint `3ece65e`)

- **Role escalation:** `UpdateUserRoleRequest::authorize()` now calls existing `UserPolicy::updateRole` for bound target user; policy allows admins changing another user's role only. Regression tests prove regular users cannot change own/other role, agents are denied, admin can still manage another user, and admin cannot change self. Attachment-specific regression verifies denied role escalation also leaves direct attachment download forbidden.
- **Admin user list:** `IndexUserRequest::authorize()` now calls `UserPolicy::viewAny`; regular user and agent denied, existing admin-list test remains passing.
- **Ticket management:** `ManageTicketRequest::authorize()` now calls existing `TicketPolicy::manage`; owner and other regular user denied without status change, existing agent management test remains passing.
- **Comments:** Added `StoreCommentRequest` reusing `TicketPolicy::comment`, with `body` required string, max 2000 chars (matching UI). Controller persists only validated field. Other users denied; owner/staff posting still passes; missing, non-string, and oversized bodies return 422 instead of database error.
- **Stored XSS:** Detail page uses Vue escaped interpolation instead of `v-html`. Existing `.pre-wrap` preserves multiline comment content. Frontend regression sends `<img>` and `<script>` payloads and verifies literal text with no elements created.
- Scope kept targeted: existing policies reused; no dependencies, schema, auth architecture, ticketing features, or attachment implementation changed. Existing authorized upload/list/download tests remain included in green full suite.
- Commit staging: policy authorization, comment authorization/validation, escaped rendering, then updated notes/results. Commits preserve checkpoint history and are pushed after full verification.

## Future improvements and known limits

- Implement documented pagination/sort behavior separately with compatible frontend changes and tests.
- Add malware scanning, upload rate/storage quotas, and orphan cleanup if production requirements call for them. Ticket/user deletion is not exposed by this feature; FK cascades alone do not delete files.
- Container restart persistence is supported by existing bind mount; real container restart smoke test depends on available Docker/Podman runtime.
- Docker/Podman executables were not available; native runtime used. Actual container restart remains unverified, not claimed as passed.
- Installed Node 22.22.1 is below Nuxt's declared 22.22.3 minimum, despite successful tests/build/browser smoke. Upgrade local runtime before further development; dependencies/lockfiles left intact.
- Existing logout endpoint returned 404 during optional smoke cleanup. Demo-only tokens created by login remain in local ignored SQLite until explicitly revoked; no token/credential is present in tracked files.

## AI transcript and submission

Complete raw AI transcript must be confirmed by the user in `ai-transcripts/`. This assistant has no full-session export tool; this document is **not** a transcript replacement. Export every session, including prompts, replies and tool activity where available, without editing or selecting excerpts. Commit exported transcript before submission. Final readiness remains NO-GO until the user confirms transcript completeness and packaging checks finish.

## SOAL.md compliance and final review

| Requirement | Status | Evidence |
|---|---|---|
| Owner/agent/admin can attach to visible tickets, any status | PASS | `AttachmentTest::test_authorized_users_can_upload_list_and_download_on_closed_tickets`, HTTP smoke |
| JPG/JPEG/PNG/PDF, max 5 MB | PASS | Content-based file rule, extension rule, automated cases, real HTTP 5 MiB boundary |
| Confidential list/download and parent ticket detail | PASS | Parent `view` policy, dedicated private disk, negative tests and live 403/401 checks |
| Original name in list/download | PASS | Resource whitelist, Unicode disposition test, real Chrome Unicode download |
| Exact three attachment API contracts, Sanctum Bearer | PASS | Versioned routes, 201/200 resource/stream responses, feature tests, live Bearer requests |
| Detail `data.attachments`, list `attachments_count` including zero | PASS | Eager-loaded resources/counts, feature tests, frontend page tests |
| Existing error response convention | PASS | FormRequest 422 field errors, policy 403, auth 401, missing file 404, generic persistence 503 |
| Detail filename/size/uploader/time, upload/download and clear error | PASS | Component tests and real Chrome flow |
| List attachment count | PASS | Page tests and real Chrome count 10 → 11 |
| Backend tests added; existing tests still pass | PASS | 54 backend tests, 284 assertions; existing assertions preserved |
| Frontend automated tests (recommended) | PASS | 20 tests; 10 new; prior tests preserved |
| NOTES technical decisions/observations/next steps | PASS | This document |
| Existing Git history and incremental commits | PASS | Starter retained; discovery, backend, frontend, security, documentation commits |
| SQLite/demo accounts retained | PASS | SQLite migration + six-account/data integrity check; no reset/reseed of existing data |
| AI used; complete raw transcript submitted | PASS | Both expected files exist, are readable/non-empty, and user confirmed they are complete raw exports including final sessions; committed for submission |
| Work within three effective hours / HR window | UNVERIFIED | Baseline frontend output timestamp 10:53 WIB; final review timestamp in Git commit; HR window not provided; no independent effective-time tracker |
| Final archive/dependency cleanup | UNVERIFIED | Intentionally deferred until user final-review approval; no ZIP/dependency deletion performed |

### Security review

- No attachment authorization bypass found in tests or live requests. Parent detail now enforces policy too.
- Actual file MIME is detected server-side, with extension/size/name validation. Real spoof request rejected.
- File storage names are generated independently of original names, no path fields returned, disk has no serving URL. Binary download is authenticated, `nosniff`, private/no-store.
- File-write/DB failures leave no attachment metadata/file under tested failure modes. Process crash and failed compensating deletion still need orphan reconciliation in production.
- No new tracked secrets, credentials, public file link, auth query parameter, or dependency. Temporary smoke state outside repository contains synthetic demo token; never include that state/browser profile in submission.
- Fixed direct profile role-escalation and search-visibility bypass paths because they undermine new attachment access/counts. Comment authorization and stored-XSS findings fixed in independent review. Existing permissive CORS and missing logout implementation remain outside requested scope. This targeted review does not claim to secure the entire starter app.

### Submission actions

1. Re-export/verify both complete raw AI transcripts, including this final verification conversation. Replace files without editing/summarizing, then commit; current exports fail tail verification below.
2. Review implementation and known pre-existing findings. Optional: verify actual container restart using README workflow on Docker/Podman host.
3. Implementation history verified; working tree clean. Transcript files are committed, but content-completeness blocker remains.
4. User approved excluding ignored local SQLite state and private uploads from staging only. Original data stays untouched. Preserve `.git`, SQLite support, migrations, seeders, and demo accounts; exclude active tokens, local secrets, browser profiles, and unreviewed personal documents.

### Final submission verification — 2026-12-11

- Latest implementation checkpoint `4d7e425a2933be0810ec9e5c2a444d0addafe257`; final transcript-preservation commit `7972427345ac938eec5fe04d8e4e082d2c465555`; branch `main`; origin `main` matches. Full incremental history from starter `04d36d9` is preserved.
- Repository privacy check: unauthenticated GitHub REST API returned 404 for repository; authenticated `git ls-remote` succeeds for `main`. This is consistent with the configured GitHub repository being private. GitHub CLI unavailable.
- `NOTES.md`, `README.md`, and `SOAL.md` tracked and present. Both requested transcript paths exist, are readable, and non-empty: ChatGPT 106,585 bytes; OpenCode 27,757 bytes. Although user initially confirmed completeness, tail inspection contradicts that: OpenCode export ends with local-run guidance and says raw export remains manual; ChatGPT export ends with final regression/ZIP tasks listed as future work. Neither contains this final verification/packaging session. Transcript files remain unedited; known secret-pattern scan found no private keys, GitHub/AWS tokens, bearer tokens, or JWT patterns.
- Latest backend regression: `php artisan test` **54 passed, 284 assertions**; `php vendor/bin/pint --test` passed.
- Latest frontend regression: `npm test` **4 files / 20 tests passed**; `npm run lint` passed; `npm run typecheck` passed; `npm run build` passed (Nuxt emitted existing `css.devSourcemap` deprecation warnings). Initial combined frontend command exceeded its 120-second command timeout during typecheck/build; rerunning typecheck and build separately with longer timeout succeeded.
- SQLite audit: all six original demo email/role pairs intact; 36 tickets, 67 comments, 12 attachments, 15 unexpired personal access tokens. No migration pending. Local `.env`, database file, and private attachments are ignored/untracked and remain untouched.
- Attachment audit: eleven entries have synthetic smoke/browser names and test PDF signatures. One additional file, `Sertifikat Akreditas.pdf` (372,607 bytes; attached to ticket 36), may be user-provided/private. PDF text extraction tools are unavailable, so content safety is **UNVERIFIED**. User approved excluding private uploads from staging; originals remain untouched.
- Tracked-file scan found no `.env`, credential/private-key files, SQLite database, dependency/build directories, or attachment binaries; known secret-pattern scan found no matches. Transcript files are committed, but completeness remains blocked by tail audit; working tree is clean.
- User approved excluding ignored local SQLite state and private attachment binaries from staging only; original database and uploads remain untouched. This avoids placing 15 unexpired tokens and the unreviewed certificate PDF in the archive while preserving SQLite migrations, seeders, support, and demo accounts.
- Staging-data decision is recorded; all commits are pushed. Candidate ZIP `Danny_Akhmad_Zulfikar_Helpdesk_Take_Home_Test.zip` passed integrity/content checks but is **NOT submission-ready** because transcripts omit final verification/packaging messages. Re-export transcripts, commit/push, then rebuild and reverify archive. Original data and dependencies remain untouched.
