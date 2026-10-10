# Contributing

## Principles
Minimal, simple, readable. The smallest change that does the job.

## Git
- `main` is prod. Never commit to it directly.
- One branch per change: `feat/…`, `fix/…`, `chore/…`.
- Every change lands through a PR that Gabe reviews.
- PR description: **what** changed, **why**, **how it was tested**, **how to undo it**.
- Merging to `main` deploys within a minute. Say in the PR if `config/teamreid.conf` changed (needs an Apache restart).

## Database migrations
- Schema changes go in a new numbered file, `db/migrations/NNN_name.sql`, never hand-edits to the live database.
- Never edit a migration after it's merged; it may already have run. Fix forward with a new one.
- Prefer additive changes (new column, new table) over dropping data.
- At most one new migration per PR.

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
