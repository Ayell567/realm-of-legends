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
