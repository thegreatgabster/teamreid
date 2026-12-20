# teamreid

A small social feed for my friend group: post quotes or photos, upvote the best, and the week's top post gets pinned. Self-hosted on a Mac mini.

**Stack:** PHP, SQLite, Apache. No frameworks, no build step.

- **Deploys itself:** a background job pulls `main` every minute, and database changes apply on the next page load.
- **No logins:** each device gets a random cookie (only its hash is stored), so you can vote once and delete your own posts.
- **Secure by default:** prepared statements, escaped output, CSRF tokens, and uploads checked by content and stored where code can't run.

Setup and operations: [docs/operations.md](docs/operations.md)
