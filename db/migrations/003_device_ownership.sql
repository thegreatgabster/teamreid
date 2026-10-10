-- Device ownership.
-- Posts remember a hash of the device that made them, so only that device can delete them.
-- Votes become one per device, so upvoting never asks who you are.

ALTER TABLE posts ADD COLUMN owner_hash TEXT;   -- sha256 of the posting device's secret cookie

CREATE TABLE votes_by_device (
  post_id     INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
  device_hash TEXT NOT NULL,
  person_id   INTEGER REFERENCES people(id),     -- the voter's name, if this device has posted before
  created_at  TEXT NOT NULL DEFAULT (datetime('now')),
  PRIMARY KEY (post_id, device_hash)
);

-- Existing votes keep their names. They're claimed by the voter's device on their next upvote.
INSERT INTO votes_by_device (post_id, device_hash, person_id, created_at)
  SELECT post_id, 'legacy-' || person_id, person_id, created_at FROM votes;

DROP TABLE votes;
ALTER TABLE votes_by_device RENAME TO votes;
