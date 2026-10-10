-- The feed: people, posts, votes.
-- IF NOT EXISTS so databases created before migrations existed adopt this as-is.

-- Everyone who can post or vote. Picked from cards; "add yourself" inserts here.
CREATE TABLE IF NOT EXISTS people (
  id         INTEGER PRIMARY KEY,
  name       TEXT NOT NULL UNIQUE COLLATE NOCASE,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- A quote (body) or a photo (filename in public/uploads/).
CREATE TABLE IF NOT EXISTS posts (
  id         INTEGER PRIMARY KEY,
  author_id  INTEGER NOT NULL REFERENCES people(id),
  said_by_id INTEGER REFERENCES people(id),   -- who said the quote, if anyone
  body       TEXT,
  photo      TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  CHECK (body IS NOT NULL OR photo IS NOT NULL)
);

-- One upvote per person per post; the primary key enforces it.
CREATE TABLE IF NOT EXISTS votes (
  post_id    INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
  person_id  INTEGER NOT NULL REFERENCES people(id),
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  PRIMARY KEY (post_id, person_id)
);
