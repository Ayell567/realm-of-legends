-- Realm of Legends: Complete Idempotent Database Setup (Schema + Seed + Phase 9 & 10)
-- Safe to run on both a new empty `realm_of_legends` database and an existing installation.

CREATE TABLE IF NOT EXISTS users (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('player', 'admin') DEFAULT 'player',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY username (username),
    UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS maps (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    width INT(11) DEFAULT 800,
    height INT(11) DEFAULT 600,
    spawn_x INT(11) DEFAULT 100,
    spawn_y INT(11) DEFAULT 100,
    background_image VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS items (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    type ENUM('weapon', 'shield', 'potion', 'quest_item') NOT NULL,
    description TEXT DEFAULT NULL,
    hp_restore INT(11) DEFAULT 0,
    attack_bonus INT(11) DEFAULT 0,
    defence_bonus INT(11) DEFAULT 0,
    price INT(11) DEFAULT 0,
    icon_image VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS monsters (
    id INT(11) NOT NULL AUTO_INCREMENT,
    map_id INT(11) DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    hp INT(11) NOT NULL,
    attack INT(11) NOT NULL,
    defence INT(11) NOT NULL,
    xp_reward INT(11) DEFAULT 20,
    gold_reward INT(11) DEFAULT 10,
    sprite_image VARCHAR(255) DEFAULT NULL,
    drop_item_id INT(11) DEFAULT NULL,
    drop_chance TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY map_id (map_id),
    CONSTRAINT monsters_map_fk
        FOREIGN KEY (map_id) REFERENCES maps (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS characters (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    name VARCHAR(50) NOT NULL,
    level INT(11) DEFAULT 1,
    xp INT(11) DEFAULT 0,
    xp_to_next_level INT(11) DEFAULT 100,
    hp INT(11) DEFAULT 100,
    max_hp INT(11) DEFAULT 100,
    attack INT(11) DEFAULT 10,
    defence INT(11) DEFAULT 5,
    gold INT(11) DEFAULT 50,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    CONSTRAINT characters_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS inventory (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    item_id INT(11) NOT NULL,
    quantity INT(11) DEFAULT 1,
    is_equipped TINYINT(1) DEFAULT 0,
    PRIMARY KEY (id),
    KEY character_id (character_id),
    KEY item_id (item_id),
    CONSTRAINT inventory_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE,
    CONSTRAINT inventory_item_fk
        FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS quests (
    id INT(11) NOT NULL AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    target_monster_id INT(11) DEFAULT NULL,
    target_count INT(11) DEFAULT 1,
    xp_reward INT(11) DEFAULT 50,
    gold_reward INT(11) DEFAULT 30,
    reward_item_id INT(11) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY target_monster_id (target_monster_id),
    KEY reward_item_id (reward_item_id),
    CONSTRAINT quests_monster_fk
        FOREIGN KEY (target_monster_id) REFERENCES monsters (id) ON DELETE SET NULL,
    CONSTRAINT quests_item_fk
        FOREIGN KEY (reward_item_id) REFERENCES items (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS player_quests (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    quest_id INT(11) NOT NULL,
    progress INT(11) DEFAULT 0,
    status ENUM('active', 'completed', 'claimed') DEFAULT 'active',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY character_id (character_id),
    KEY quest_id (quest_id),
    CONSTRAINT player_quests_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE,
    CONSTRAINT player_quests_quest_fk
        FOREIGN KEY (quest_id) REFERENCES quests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS player_progress (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    current_map_id INT(11) DEFAULT NULL,
    pos_x INT(11) DEFAULT 100,
    pos_y INT(11) DEFAULT 100,
    dark_ruins_unlocked TINYINT(1) NOT NULL DEFAULT 0,
    ashen_citadel_unlocked TINYINT(1) NOT NULL DEFAULT 0,
    last_saved TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY character_id (character_id),
    KEY current_map_id (current_map_id),
    CONSTRAINT player_progress_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE,
    CONSTRAINT player_progress_map_fk
        FOREIGN KEY (current_map_id) REFERENCES maps (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS battle_logs (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    monster_id INT(11) NOT NULL,
    result ENUM('victory', 'defeat', 'fled') NOT NULL,
    xp_gained INT(11) DEFAULT 0,
    gold_gained INT(11) DEFAULT 0,
    fought_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY character_id (character_id),
    KEY monster_id (monster_id),
    CONSTRAINT battle_logs_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE,
    CONSTRAINT battle_logs_monster_fk
        FOREIGN KEY (monster_id) REFERENCES monsters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS player_treasures (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    treasure_key VARCHAR(64) NOT NULL,
    opened_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_treasure (character_id, treasure_key),
    CONSTRAINT player_treasures_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ensure Phase 10 columns exist if upgrading an older database
ALTER TABLE player_progress
    ADD COLUMN IF NOT EXISTS dark_ruins_unlocked TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS ashen_citadel_unlocked TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE monsters
    ADD COLUMN IF NOT EXISTS drop_item_id INT(11) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS drop_chance TINYINT UNSIGNED NOT NULL DEFAULT 0;

-- Seed Maps
INSERT IGNORE INTO maps
    (id, name, description, width, height, spawn_x, spawn_y)
VALUES
    (1, 'Emerald Village', 'Kampung permulaan yang aman untuk pengembara baharu.', 800, 600, 400, 320),
    (2, 'Shadow Forest', 'Hutan gelap yang dihuni oleh raksasa liar.', 800, 600, 70, 300);

INSERT INTO maps (name, description, width, height, spawn_x, spawn_y)
SELECT 'Dark Ruins', 'A sunken ruin of dark stone, poisoned ground, and the Ruins Warden.', 800, 600, 400, 540
WHERE NOT EXISTS (SELECT 1 FROM maps WHERE name = 'Dark Ruins');

INSERT INTO maps (name, description, width, height, spawn_x, spawn_y)
SELECT 'Ashen Citadel', 'A scorched fortress of black stone, cursed embers, and the Infernal Regent.', 800, 600, 400, 540
WHERE NOT EXISTS (SELECT 1 FROM maps WHERE name = 'Ashen Citadel');

-- Seed Items
INSERT IGNORE INTO items
    (id, name, type, description, hp_restore, attack_bonus, defence_bonus, price)
VALUES
    (1, 'Health Potion', 'potion', 'Memulihkan 30 HP semasa perlawanan.', 30, 0, 0, 15),
    (2, 'Wooden Sword', 'weapon', 'Pedang latihan asas.', 0, 5, 0, 25),
    (3, 'Wooden Shield', 'shield', 'Perisai kayu ringan.', 0, 0, 4, 20);

INSERT INTO items (name, type, description, hp_restore, attack_bonus, defence_bonus, price)
SELECT 'Shadow Essence', 'quest_item', 'A condensed fragment of dark energy from the Ruins.', 0, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Shadow Essence');

INSERT INTO items (name, type, description, hp_restore, attack_bonus, defence_bonus, price)
SELECT 'Ancient Core', 'quest_item', 'The Warden''s power source, warm with lingering magic.', 0, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Ancient Core');

INSERT INTO items (name, type, description, hp_restore, attack_bonus, defence_bonus, price)
SELECT 'Ashen Sigil', 'quest_item', 'A volcanic mark carried by the Citadel''s elite guards.', 0, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM items WHERE name = 'Ashen Sigil');

-- Seed Monsters
INSERT IGNORE INTO monsters
    (id, map_id, name, hp, attack, defence, xp_reward, gold_reward)
VALUES
    (1, 2, 'Forest Slime', 35, 6, 2, 25, 15),
    (2, 2, 'Wild Goblin', 55, 10, 4, 45, 30);

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Shadow Knight', 110, 14, 6, 120, 150,
       (SELECT id FROM items WHERE name = 'Shadow Essence' LIMIT 1), 50
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = ruins.id AND existing.name = 'Shadow Knight'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Shadow Skeleton', 83, 15, 6, 105, 42,
       (SELECT id FROM items WHERE name = 'Shadow Essence' LIMIT 1), 60
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = ruins.id AND existing.name = 'Shadow Skeleton'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Dark Golem', 99, 18, 8, 135, 60,
       (SELECT id FROM items WHERE name = 'Shadow Essence' LIMIT 1), 70
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = ruins.id AND existing.name = 'Dark Golem'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT ruins.id, 'Ruins Warden', 225, 21, 9, 220, 180,
       (SELECT id FROM items WHERE name = 'Ancient Core' LIMIT 1), 100
FROM maps ruins
WHERE ruins.name = 'Dark Ruins'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = ruins.id AND existing.name = 'Ruins Warden'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT citadel.id, 'Ashen Sentinel', 150, 22, 10, 180, 80,
       (SELECT id FROM items WHERE name = 'Ashen Sigil' LIMIT 1), 70
FROM maps citadel
WHERE citadel.name = 'Ashen Citadel'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = citadel.id AND existing.name = 'Ashen Sentinel'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT citadel.id, 'Magma Wyrm', 165, 25, 8, 210, 100,
       (SELECT id FROM items WHERE name = 'Ashen Sigil' LIMIT 1), 80
FROM maps citadel
WHERE citadel.name = 'Ashen Citadel'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = citadel.id AND existing.name = 'Magma Wyrm'
  );

INSERT INTO monsters (map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance)
SELECT citadel.id, 'Infernal Regent', 320, 28, 12, 400, 350,
       (SELECT id FROM items WHERE name = 'Ashen Sigil' LIMIT 1), 100
FROM maps citadel
WHERE citadel.name = 'Ashen Citadel'
  AND NOT EXISTS (
      SELECT 1 FROM monsters existing WHERE existing.map_id = citadel.id AND existing.name = 'Infernal Regent'
  );

-- Seed Quests
INSERT IGNORE INTO quests
    (id, title, description, target_monster_id, target_count, xp_reward, gold_reward, reward_item_id)
VALUES
    (1, 'Pembersihan Hutan', 'Kalahkan 3 Forest Slime di Shadow Forest.', 1, 3, 80, 50, 1);
