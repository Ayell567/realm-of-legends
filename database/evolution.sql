-- Realm of Legends: Grand Evolution Migration (Phases 1-6)
-- Classes, Mana (MP), Skill Trees, Rarity/Affixes/Enchantments, Alchemy, Companions, Achievements & Endless Astral Rift.
-- 100% Idempotent on MariaDB / MySQL; preserves all existing characters and progress.

-- 1. Enhance `characters` with Class, MP, Active Companion, Equipped Title & Endless Rift record
ALTER TABLE characters
    ADD COLUMN IF NOT EXISTS hero_class ENUM('knight', 'rogue', 'mage', 'warden') NOT NULL DEFAULT 'knight',
    ADD COLUMN IF NOT EXISTS mp INT(11) NOT NULL DEFAULT 60,
    ADD COLUMN IF NOT EXISTS max_mp INT(11) NOT NULL DEFAULT 60,
    ADD COLUMN IF NOT EXISTS active_companion VARCHAR(32) NOT NULL DEFAULT 'wisp',
    ADD COLUMN IF NOT EXISTS active_title VARCHAR(64) NOT NULL DEFAULT 'Adventurer',
    ADD COLUMN IF NOT EXISTS highest_rift_floor INT(11) NOT NULL DEFAULT 0;

-- Scale existing characters' max_mp & mp cleanly with their level if still at default 60
UPDATE characters
SET max_mp = 50 + (level * 10),
    mp = 50 + (level * 10)
WHERE max_mp = 60 AND level > 1;

-- 2. Enhance `inventory` with Rarity, Elemental Runestone Enchantment, and Random Affix
ALTER TABLE inventory
    ADD COLUMN IF NOT EXISTS rarity ENUM('common', 'uncommon', 'rare', 'epic', 'legendary') NOT NULL DEFAULT 'common',
    ADD COLUMN IF NOT EXISTS enchant_element ENUM('none', 'fire', 'frost', 'poison', 'lightning', 'astral') NOT NULL DEFAULT 'none',
    ADD COLUMN IF NOT EXISTS affix_key VARCHAR(32) DEFAULT NULL;

-- 3.Enhance `items` with mana_restore & buff_type for Alchemy Elixirs
ALTER TABLE items
    ADD COLUMN IF NOT EXISTS mp_restore INT(11) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS buff_type VARCHAR(32) DEFAULT NULL;

-- 4. Skill Tree Talents Table
CREATE TABLE IF NOT EXISTS character_talents (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    talent_key VARCHAR(40) NOT NULL,
    rank TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_talent (character_id, talent_key),
    CONSTRAINT character_talents_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Unlockable Companion Familiars Table
CREATE TABLE IF NOT EXISTS character_companions (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    companion_key VARCHAR(32) NOT NULL,
    unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_companion (character_id, companion_key),
    CONSTRAINT character_companions_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Grant starter companion (`wisp` - Glow Wisp) to all existing characters
INSERT IGNORE INTO character_companions (character_id, companion_key)
SELECT id, 'wisp' FROM characters;

-- 6. Achievements & Titles Table
CREATE TABLE IF NOT EXISTS character_achievements (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    achievement_key VARCHAR(48) NOT NULL,
    unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_achievement (character_id, achievement_key),
    CONSTRAINT character_achievements_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 7. Seed Alchemy Tactical Elixirs & Mana Vials (`items` IDs 31..34)
INSERT INTO items (id, name, type, description, hp_restore, mp_restore, buff_type, attack_bonus, defence_bonus, hp_bonus, price, tier) VALUES
    (31, 'Arcane Mana Vial', 'potion', 'Restores 45 MP to fuel class skills and elemental spells.', 15, 45, NULL, 0, 0, 0, 28, 2),
    (32, 'Tonic of Fury', 'potion', 'Brewed battle tonic granting +30% Attack surge for 3 combat turns and +40 HP.', 40, 15, 'fury', 0, 0, 0, 65, 3),
    (33, 'Aegis Draught', 'potion', 'Alchemical ward granting a 75-HP Shield Barrier in battle and +35 HP.', 35, 15, 'barrier', 0, 0, 0, 75, 3),
    (34, 'Panacea Elixir', 'potion', 'Master apothecary cure restoring 150 HP, 60 MP, and cleansing negative effects.', 150, 60, 'cleanse', 0, 0, 0, 120, 4)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    hp_restore = VALUES(hp_restore),
    mp_restore = VALUES(mp_restore),
    buff_type = VALUES(buff_type),
    price = VALUES(price),
    tier = VALUES(tier);
