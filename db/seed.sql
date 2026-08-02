-- Placeholder crew so the site has something to render before you add real people.
-- Edit or delete these; nothing in the code depends on them.

INSERT INTO characters (slug, name, tagline, bio, photo) VALUES
  ('the-captain', 'The Captain', 'Has a plan. The plan is bad.',
   'First to suggest the road trip, last to check the tire pressure. Undefeated at deciding where everyone eats.', NULL),
  ('the-oracle',  'The Oracle',  'Called it in 2019.',
   'Remembers every dumb thing anyone has ever said, timestamped. Dangerous at reunions.', NULL),
  ('the-chef',    'The Chef',    'It needs more garlic.',
   'Turns up two hours early to cook and refuses all help. The kitchen is a no-fly zone.', NULL),
  ('the-ghost',   'The Ghost',   'Left the chat. Still watching.',
   'Replies to a group text from four days ago as if no time has passed.', NULL);

INSERT INTO quotes (character_id, body, submitted_by) VALUES
  ((SELECT id FROM characters WHERE slug = 'the-captain'), 'Trust me, it''s a shortcut.', 'everyone'),
  ((SELECT id FROM characters WHERE slug = 'the-oracle'),  'I''m not saying I told you so. I''m saying check the group chat.', 'the chef'),
  ((SELECT id FROM characters WHERE slug = 'the-chef'),    'Nobody touch anything.', 'the captain'),
  ((SELECT id FROM characters WHERE slug = 'the-ghost'),   'wait what happened', 'the oracle');
