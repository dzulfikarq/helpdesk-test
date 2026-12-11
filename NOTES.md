# Implementation Notes — Ticket Attachments

## Source of truth and scope

`SOAL.md` governs this change. Work started on 2026-12-11 around 10:47 WIB; maximum effective work budget is three hours. Preserve Laravel 13, Nuxt 4, TypeScript, Sanctum, SQLite, demo data, existing tests, and Git history. No dependency changes, redesign, push, ZIP, or dependency cleanup.

## Discovery and baseline

- Initial `git status --short` was empty. History contained `04d36d9 chore: initial starter` only.
- Backend uses versioned API controllers, FormRequests, resources, Eloquent relationships, automatically discovered policies, Sanctum Bearer tokens, PHPUnit `RefreshDatabase`, and in-memory SQLite.
- `TicketPolicy::view` permits owner and staff. Existing ticket detail did not invoke this policy; adding confidential attachments requires fixing this entry point too.
- Ticket list currently returns an unpaginated collection ordered by creation time/id, despite README documenting pagination and sort parameters. Preserve actual behavior rather than expand this task.
- Existing resources perform lazy reporter/assignee loading and comment-count queries. Eager loading/counts will be applied to the touched list/detail queries.
- Existing comment controller lacks policy/validation and detail renders comment HTML. These are pre-existing observations, not attachment scope.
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
- Interpret 5 MB as **5 MiB (5 × 1024 × 1024 = 5,242,880 bytes)**, Laravel `max:5120` in KiB. Validate actual detected MIME using Laravel file rules plus allowed filename extensions. Client MIME alone is never trusted.
- Store file before metadata; on database failure roll back transaction and delete stored file. Return generic storage errors rather than exposing filesystem paths. Process termination between filesystem/database operations remains a documented cross-system atomicity limit.
- Authenticated download streams bytes with original filename, attachment disposition, private/no-store caching, and `nosniff`; missing file returns 404 after authorization.
- Frontend upload uses FormData with field `file`, no manual Content-Type; download uses existing authenticated API with blob response and a temporary object URL, never token in URL.

## Run and test

Follow README for native or Compose startup. Existing databases need `cd backend` then `php artisan migrate` (never `migrate:fresh`). Run backend `php artisan test` and `vendor/bin/pint --test`; frontend `npm test`, `npm run lint`, `npm run typecheck`.

Local Windows validation uses PHP 8.4.15 in `C:\laragon\bin\php\php-8.4.15-Win32-vs17-x64` and temporary INI in `%LOCALAPPDATA%\Temp\opencode\helpdesk-php`. This is environment-specific, not a project runtime dependency.

## Verification results

- Backend implementation check: `php artisan test` **40 passed, 221 assertions**, 2205 ms (17 existing + 23 attachment cases). `php vendor/bin/pint --dirty` and `php vendor/bin/pint --test` passed.
- Initial new-test run found two failures and one error: fake file MIME override tested fake detector behavior rather than client MIME; temporary image lifetime was too short; Unicode download assertion inspected ASCII fallback rather than RFC 5987 original filename. New tests corrected to use real UploadedFile with spoofed client MIME, retained temp-file reference, and encoded filename header assertion. No existing tests changed.
- Baseline frontend lint: zero errors, one pre-existing `vue/no-v-html` warning; typecheck passed.
- Frontend implementation check: `npm test` **4 files passed, 19 tests passed**, 4.78 s (10 existing + 9 new). `npm run typecheck` passed. Lint has no errors and the same pre-existing `vue/no-v-html` warning.
- Page integration test exposed a real Nuxt 4 shallow-ref issue: pushing into nested `useAsyncData` response did not update rendered attachments. Detail upload handler now replaces the response object immutably; integration test verifies immediate rendering without another API request.
- New frontend test iterations corrected FormData identity assertion (platform may clone File) and incomplete route mock needed by NuxtLink. Existing tests untouched.
- Final regression/runtime verification pending. No browser success claimed yet.

## Future improvements and known limits

- Address pre-existing comment authorization/HTML rendering and ticket-search SQL interpolation separately.
- Implement documented pagination/sort behavior separately with compatible frontend changes and tests.
- Add malware scanning, upload rate/storage quotas, and orphan cleanup if production requirements call for them. Ticket/user deletion is not exposed by this feature; FK cascades alone do not delete files.
- Container restart persistence is supported by existing bind mount; real container restart smoke test depends on available Docker/Podman runtime.

## AI transcript and submission

Complete raw AI transcript must be exported into `ai-transcripts/` by the user. This assistant has no full-session export tool; this document is **not** a transcript replacement. Export every session, including prompts, replies and tool activity where available, without editing or selecting excerpts. Commit exported transcript before submission. Final readiness remains NO-GO until full transcript and final checks are complete.
