-- teamreid.com schema
-- Rebuild with: bin/init-db.sh --force

PRAGMA foreign_keys = ON;

CREATE TABLE characters (
  id         INTEGER PRIMARY KEY,
  slug       TEXT NOT NULL UNIQUE,        -- url-safe id, e.g. "big-mike"
  name       TEXT NOT NULL,
  tagline    TEXT,                        -- one-liner under the name
  bio        TEXT,
  photo      TEXT,                        -- filename inside public/assets/img/
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE quotes (
  id           INTEGER PRIMARY KEY,
  character_id INTEGER NOT NULL REFERENCES characters(id) ON DELETE CASCADE,
  body         TEXT NOT NULL,
  submitted_by TEXT,
  created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE reactions (
  id           INTEGER PRIMARY KEY,
  character_id INTEGER NOT NULL REFERENCES characters(id) ON DELETE CASCADE,
  emoji        TEXT NOT NULL,
  created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_quotes_character    ON quotes(character_id);
CREATE INDEX idx_reactions_character ON reactions(character_id);
