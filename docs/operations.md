# teamreid operations

A tiny social feed for the friend group: post a quote or a photo, upvote the best ones.
Apache + PHP + SQLite, served from a Mac mini on the home network. No frameworks.

## Layout

```
public/     DocumentRoot — the only web-reachable directory
  uploads/  posted photos (gitignored, PHP disabled here)
src/        db.php (PDO helper), helpers.php (escaping/CSRF/uploads), feed.php (queries, ranking), layout.php
db/         migrations/ — numbered schema changes, applied automatically
data/       SQLite database — outside the webroot on purpose
config/     Apache vhost, Include'd from httpd.conf
bin/        autopull.sh (deploy), reset-db.sh
```

The database lives in `data/`, a sibling of `public/`, so it can't be fetched over HTTP
no matter how the web server is configured.

## Running it

```bash
sudo brew services start httpd
```

`sudo` matters twice: root is needed to bind port 80, and it installs a system
LaunchDaemon that starts at boot without anyone logging in. Without `sudo` you'd get a
per-login agent that dies when you log out.

| | |
|---|---|
| Restart after a config change | `sudo brew services restart httpd` |
| Stop | `sudo brew services stop httpd` |
| Check config before restarting | `/opt/homebrew/bin/httpd -t` |
| Error log | `tail -f /opt/homebrew/var/log/httpd/teamreid-error.log` |

Always run `httpd -t` before restarting — a syntax error takes the site down until you
notice.

## Apache configuration

Two places:

- `/opt/homebrew/etc/httpd/httpd.conf` — `Listen 80`, `LoadModule php_module`,
  `User/Group _www`, and an `Include` pointing at this repo.
  Original saved as `httpd.conf.orig`.
- `config/teamreid.conf` — the vhost. Lives here so it's version-controlled with the site.

## Deploying

Merge a PR on GitHub. That's it: a background job on the Mac pulls `main` every minute,
and the next page load applies any new database migrations.

```
merge PR ──▶ bin/autopull.sh pulls main (≤ 60 s) ──▶ next page load runs new db/migrations/*.sql ──▶ live
```

Install the job once:

```bash
cp ~/teamreid/config/com.teamreid.autopull.plist ~/Library/LaunchAgents/
launchctl bootstrap gui/$(id -u) ~/Library/LaunchAgents/com.teamreid.autopull.plist
```

| | |
|---|---|
| Deploy log | `tail ~/Library/Logs/teamreid-autopull.log` |
| Pause deploys | `launchctl bootout gui/$(id -u)/com.teamreid.autopull` |
| Preview a branch | `git checkout <branch>` — auto-pull skips anything but `main` |

Only a change to `config/teamreid.conf` still needs a manual `sudo brew services restart httpd`;
the PR will say so.

## Database

Created automatically on first page load. Schema changes are numbered files in
`db/migrations/`. The database records the last one it ran in `PRAGMA user_version`, and
`src/db.php` runs any newer files once, in order, in one transaction.

```bash
sqlite3 data/teamreid.sqlite "PRAGMA user_version"   # which migration it's on
bin/reset-db.sh                                      # wipe everything; rebuilt on next load
```

Apache runs as `_www` and needs write access to the **directory**, not just the file —
SQLite creates `-wal` and `-shm` sidecars next to the database:

```bash
sudo chgrp -R _www data && chmod -R 775 data
```

Forgetting this produces `attempt to write a readonly database` even though the file
itself looks writable.

## How the feed works

- **Post**: a quote (optionally "who said it") or a photo. You pick who you are on the post screen; the
  phone remembers it in a cookie. That is a convenience, not a login.
- **Upvote**: one per device per post; tap again to take it back. Never asks who you are; the voter's
  name shows if that device has posted before.
- **Delete**: only the device that made a post sees its Delete button. Each browser gets a random secret
  cookie; posts store only its sha256 hash. Older posts (and lost cookies) need the manual route:
  `sqlite3 data/teamreid.sqlite "PRAGMA foreign_keys=ON; DELETE FROM posts WHERE id = N;"`
- **Ranking**: `(upvotes + 1) / (days_old + 1)^1.5` — votes push up, age pulls down.
- **Quote of the week**: the most-upvoted post from the last 7 days, pinned on top.

Photos need Apache to write `public/uploads/`:

```bash
sudo chgrp _www public/uploads && chmod 775 public/uploads
```

## House rules for the code

- Every query uses prepared statements. Never interpolate into SQL.
- Every value echoed into HTML goes through `e()`. Values are stored raw and escaped on
  output, not the other way round.
- Mutations are POST-only, CSRF-checked, and redirect afterwards so refresh doesn't
  resubmit.
- Uploads are checked by file content, renamed randomly, and served from a folder where PHP is off.

## Still to do

- Pick a domain — teamreid.com is already owned by someone else
- DDNS for the changing home IP
- Port forward 80/443 to this Mac
- Let's Encrypt via certbot — check first whether the ISP blocks inbound port 80; if so
  use the DNS-01 challenge instead
