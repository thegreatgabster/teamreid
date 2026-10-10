# Contributing

## Principles
Minimal, simple, readable. The smallest change that does the job.

## Git
- `main` is prod. Never commit to it directly.
- One branch per change: `feat/…`, `fix/…`, `chore/…`.
- Every change lands through a PR that Gabe reviews.
- PR description: **what** changed, **why**, **how it was tested**, **how to undo it**.
- Schema changes go in numbered files (`db/migrations/NNN_name.sql`), never hand-edits to the live database.

## Security
- SQL: prepared statements only. Never interpolate input.
- HTML: every echoed value goes through `e()`.
- Mutations: POST + CSRF token, then redirect.
- Uploads: images only (JPEG/PNG/GIF/WebP), checked by content not filename, random filename, size-capped. The upload folder never executes code.
- No secrets, database files, or photos in git.

## Style
- Plain PHP and CSS. No frameworks, no build step.
- `php -l` every changed file before committing.
- Phone-first layout.
