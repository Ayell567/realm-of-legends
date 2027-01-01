ALTER TABLE player_progress
    ADD COLUMN IF NOT EXISTS dark_ruins_unlocked TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS ashen_citadel_unlocked TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE monsters
    ADD COLUMN IF NOT EXISTS drop_item_id INT(11) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS drop_chance TINYINT UNSIGNED NOT NULL DEFAULT 0;

INSERT INTO maps (name, description, width, height, spawn_x, spawn_y)
SELECT
    'Ashen Citadel',
    'A scorched fortress of black stone, cursed embers, and the Infernal Regent.',
    800,
    600,
    400,
    540
WHERE NOT EXISTS (
    SELECT 1 FROM maps WHERE name = 'Ashen Citadel'
);

UPDATE maps
SET description = 'A sunken ruin of dark stone, poisoned ground, and the Ruins Warden.',
    width = 800,
    height = 600,
    spawn_x = 400,
    spawn_y = 540
WHERE name = 'Dark Ruins';

INSERT INTO items (name, type, description, hp_restore, attack_bonus, defence_bonus, price)
SELECT 'Shadow Essence', 'quest_item', 'A condensed fragment of dark energy from the Ruins.',
       0, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Shadow Essence');

INSERT INTO items (name, type, description, hp_restore, attack_bonus, defence_bonus, price)
SELECT 'Ancient Core', 'quest_item', 'The Warden''s power source, warm with lingering magic.',
       0, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Ancient Core');

INSERT INTO items (name, type, description, hp_restore, attack_bonus, defence_bonus, price)
SELECT 'Ashen Sigil', 'quest_item', 'A volcanic mark carried by the Citadel''s elite guards.',
       0, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Ashen Sigil');

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Shadow Skeleton', 83, 15, 6, 105, 42,
       (SELECT id FROM items WHERE name = 'Shadow Essence' LIMIT 1), 60
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing
      WHERE existing.map_id = ruins.id AND existing.name = 'Shadow Skeleton'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Dark Golem', 99, 18, 8, 135, 60,
       (SELECT id FROM items WHERE name = 'Shadow Essence' LIMIT 1), 70
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing
      WHERE existing.map_id = ruins.id AND existing.name = 'Dark Golem'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Ruins Warden', 225, 21, 9, 220, 180,
       (SELECT id FROM items WHERE name = 'Ancient Core' LIMIT 1), 100
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing
      WHERE existing.map_id = ruins.id AND existing.name = 'Ruins Warden'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT citadel.id, 'Ashen Sentinel', 150, 22, 10, 180, 80,
       (SELECT id FROM items WHERE name = 'Ashen Sigil' LIMIT 1), 70
FROM maps citadel
WHERE citadel.name = 'Ashen Citadel'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing
      WHERE existing.map_id = citadel.id AND existing.name = 'Ashen Sentinel'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT citadel.id, 'Magma Wyrm', 165, 25, 8, 210, 100,
       (SELECT id FROM items WHERE name = 'Ashen Sigil' LIMIT 1), 80
FROM maps citadel
WHERE citadel.name = 'Ashen Citadel'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing
      WHERE existing.map_id = citadel.id AND existing.name = 'Magma Wyrm'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT citadel.id, 'Infernal Regent', 320, 28, 12, 400, 350,
       (SELECT id FROM items WHERE name = 'Ashen Sigil' LIMIT 1), 100
FROM maps citadel
WHERE citadel.name = 'Ashen Citadel'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing
      WHERE existing.map_id = citadel.id AND existing.name = 'Infernal Regent'
  );

UPDATE monsters m
INNER JOIN maps ruins ON ruins.id = m.map_id
SET m.drop_item_id = (SELECT id FROM items WHERE name = 'Shadow Essence' LIMIT 1),
    m.drop_chance = 50
WHERE ruins.name = 'Dark Ruins' AND m.name = 'Shadow Knight' AND m.drop_item_id IS NULL;

UPDATE player_progress p
INNER JOIN characters c ON c.id = p.character_id
SET p.dark_ruins_unlocked = 1
WHERE EXISTS (
    SELECT 1
    FROM player_quests pq
    INNER JOIN quests q ON q.id = pq.quest_id
    WHERE pq.character_id = c.id
      AND q.title = 'Pembersihan Hutan'
      AND pq.status = 'completed'
) OR EXISTS (
    SELECT 1
    FROM battle_logs bl
    INNER JOIN monsters m ON m.id = bl.monster_id
    INNER JOIN maps forest ON forest.id = m.map_id
    WHERE bl.character_id = c.id
      AND forest.name = 'Shadow Forest'
      AND m.name = 'Wild Goblin'
      AND bl.result = 'victory'
);
