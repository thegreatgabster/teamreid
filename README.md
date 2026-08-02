# teamreid.com

A small site for the friend group. Apache + PHP + SQLite, served from a Mac mini on the LAN.

## Layout

```
public/     DocumentRoot — the only web-reachable directory
src/        db.php (PDO helper), helpers.php (escaping/CSRF), layout.php
db/         schema.sql, seed.sql
data/       SQLite database — outside the webroot on purpose
config/     Apache vhost, Include'd from httpd.conf
bin/        init-db.sh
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

## Database

```bash
bin/init-db.sh            # build it (refuses to clobber)
bin/init-db.sh --force    # wipe and rebuild from schema.sql + seed.sql
sqlite3 data/teamreid.sqlite
```

Apache runs as `_www` and needs write access to the **directory**, not just the file —
SQLite creates `-wal` and `-shm` sidecars next to the database:

```bash
sudo chgrp -R _www data && chmod -R 775 data
```

Forgetting this produces `attempt to write a readonly database` even though the file
itself looks writable.

## Adding a character

```sql
INSERT INTO characters (slug, name, tagline, bio, photo)
VALUES ('slug-here', 'Name', 'One-liner', 'Longer bio', 'photo.jpg');
```

Drop the photo in `public/assets/img/`. `photo` is just the filename. Leave it `NULL` and
the site renders an initial instead. Photos are gitignored — real people.

## House rules for the code

- Every query uses prepared statements. Never interpolate into SQL.
- Every value echoed into HTML goes through `e()`. Values are stored raw and escaped on
  output, not the other way round.
- Mutations are POST-only, CSRF-checked, and redirect afterwards so refresh doesn't
  resubmit.
- Reaction emoji are whitelisted in `src/helpers.php`.

## Still to do

- Register teamreid.com
- DDNS for the changing home IP
- Port forward 80/443 to this Mac
- Let's Encrypt via certbot — check first whether the ISP blocks inbound port 80; if so
  use the DNS-01 challenge instead
- Set `display_errors = Off` in php.ini before going public
