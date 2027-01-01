CREATE TABLE IF NOT EXISTS player_treasures (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    treasure_key VARCHAR(64) NOT NULL,
    opened_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_treasure (character_id, treasure_key),
    CONSTRAINT player_treasures_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO maps (name, description, width, height, spawn_x, spawn_y)
SELECT
    'Dark Ruins',
    'Ancient stone halls guarded by the Shadow Knight.',
    800,
    600,
    400,
    540
WHERE NOT EXISTS (
    SELECT 1 FROM maps WHERE name = 'Dark Ruins'
);

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward)
SELECT ruins.id, 'Shadow Knight', 110, 14, 6, 120, 150
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1
      FROM monsters existing
      WHERE existing.map_id = ruins.id AND existing.name = 'Shadow Knight'
  );
