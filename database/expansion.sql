-- Realm of Legends: Grand Kingdom Expansion (54 Maps, Gear Forge, AI Archetypes, Quests, Puzzles & Waystones)
-- Idempotent migration for MariaDB / MySQL. Preserves all existing users, characters, and progress.

-- 1. Enhance `maps` table
ALTER TABLE maps
    ADD COLUMN IF NOT EXISTS region VARCHAR(60) NOT NULL DEFAULT 'Emerald Heartland',
    ADD COLUMN IF NOT EXISTS biome VARCHAR(32) NOT NULL DEFAULT 'meadow',
    ADD COLUMN IF NOT EXISTS recommended_level INT(11) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS difficulty VARCHAR(24) NOT NULL DEFAULT 'Safe',
    ADD COLUMN IF NOT EXISTS has_waystone TINYINT(1) NOT NULL DEFAULT 0;

-- 2. Enhance `items` and `inventory` for non-duplicate equipment & Blacksmith +1..+10 upgrades
ALTER TABLE items
    MODIFY COLUMN type ENUM('weapon', 'shield', 'armor', 'relic', 'potion', 'material', 'quest_item') NOT NULL,
    ADD COLUMN IF NOT EXISTS hp_bonus INT(11) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS tier TINYINT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS upgrade_material_id INT(11) DEFAULT NULL;

ALTER TABLE inventory
    ADD COLUMN IF NOT EXISTS upgrade_level TINYINT UNSIGNED NOT NULL DEFAULT 0;

-- 3. Enhance `monsters` with AI archetypes & boss flags
ALTER TABLE monsters
    ADD COLUMN IF NOT EXISTS drop_item_id INT(11) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS drop_chance TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS ai_type ENUM('patrol', 'stalker', 'ranged', 'guardian', 'boss') NOT NULL DEFAULT 'patrol',
    ADD COLUMN IF NOT EXISTS is_boss TINYINT(1) NOT NULL DEFAULT 0;

-- 4. Create `player_discoveries` (World Map & Waystone Fast-Travel) and `player_puzzles`
CREATE TABLE IF NOT EXISTS player_discoveries (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    map_id INT(11) NOT NULL,
    discovered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_map (character_id, map_id),
    CONSTRAINT player_discoveries_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE,
    CONSTRAINT player_discoveries_map_fk
        FOREIGN KEY (map_id) REFERENCES maps (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS player_puzzles (
    id INT(11) NOT NULL AUTO_INCREMENT,
    character_id INT(11) NOT NULL,
    puzzle_key VARCHAR(64) NOT NULL,
    solved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_character_puzzle (character_id, puzzle_key),
    CONSTRAINT player_puzzles_character_fk
        FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Update existing 4 maps & insert 50 new maps (54 maps total across 9 regions)
UPDATE maps SET region = 'Emerald Heartland', biome = 'village', width = 800, height = 600, spawn_x = 400, spawn_y = 320, recommended_level = 1, difficulty = 'Safe', has_waystone = 1 WHERE id = 1;
UPDATE maps SET region = 'Shadow Wilds', biome = 'forest', width = 800, height = 600, spawn_x = 70, spawn_y = 300, recommended_level = 2, difficulty = 'Normal', has_waystone = 1 WHERE id = 2;
UPDATE maps SET region = 'Sunken Catacombs', biome = 'ruins', width = 800, height = 600, spawn_x = 400, spawn_y = 530, recommended_level = 5, difficulty = 'Hard', has_waystone = 1 WHERE id = 3;
UPDATE maps SET region = 'Ashen Wastes', biome = 'volcanic', width = 800, height = 600, spawn_x = 400, spawn_y = 530, recommended_level = 20, difficulty = 'Nightmare', has_waystone = 1 WHERE id = 4;

INSERT INTO maps (id, name, description, width, height, spawn_x, spawn_y, region, biome, recommended_level, difficulty, has_waystone) VALUES
    -- Region 1: Emerald Heartland (1, 5..9)
    (5, 'Sunlit Meadow', 'Rolling golden wildflowers bordering Emerald Village.', 800, 600, 400, 520, 'Emerald Heartland', 'meadow', 1, 'Safe', 0),
    (6, 'Whispering Orchard', 'Ancient fruit groves humming with gentle wind spirits.', 800, 600, 90, 300, 'Emerald Heartland', 'meadow', 2, 'Normal', 0),
    (7, 'Miller''s Crossing', 'A stone bridge spanning clear highland streams.', 800, 600, 400, 520, 'Emerald Heartland', 'meadow', 2, 'Normal', 0),
    (8, 'Verdant Watchtower', 'Outpost of Mystic Sage Lyris overlooking the northern frontier.', 800, 600, 400, 520, 'Emerald Heartland', 'village', 2, 'Safe', 1),
    (9, 'Elderwood Border', 'Mossy boundary stones marking the edge of the wilds.', 800, 600, 90, 300, 'Emerald Heartland', 'meadow', 3, 'Normal', 0),

    -- Region 2: Shadow Wilds (2, 10..15)
    (10, 'Bramble Hollow', 'Twisted thorn thickets hiding ambushing forest beasts.', 800, 600, 400, 90, 'Shadow Wilds', 'forest', 3, 'Normal', 0),
    (11, 'Fungal Grotto', 'Bioluminescent mushrooms lighting a damp woodland basin.', 800, 600, 90, 300, 'Shadow Wilds', 'forest', 3, 'Normal', 0),
    (12, 'Moonlit Clearing', 'A silver-lit glade where ancient druids once gathered.', 800, 600, 400, 520, 'Shadow Wilds', 'forest', 4, 'Normal', 0),
    (13, 'Spiderweb Canopy', 'Dense timber draped in silken snares and lurking hunters.', 800, 600, 90, 300, 'Shadow Wilds', 'forest', 4, 'Normal', 0),
    (14, 'Bandit Palisade', 'Makeshift timber fortifications seized by forest raiders.', 800, 600, 400, 520, 'Shadow Wilds', 'forest', 4, 'Hard', 0),
    (15, 'Ancient Treant Grove', 'Sacred heart of the forest guarded by Elder Thornback and a druid rune puzzle.', 800, 600, 400, 520, 'Shadow Wilds', 'forest', 5, 'Hard', 1),

    -- Region 3: Sunken Catacombs (3, 16..20)
    (16, 'Hall of Echoes', 'Pillared stone gallery resonating with an ancient runic sequence.', 800, 600, 90, 300, 'Sunken Catacombs', 'ruins', 5, 'Hard', 0),
    (17, 'Drowned Cloister', 'Flooded arches and cracked masonry patrolled by restless dead.', 800, 600, 400, 90, 'Sunken Catacombs', 'ruins', 6, 'Hard', 0),
    (18, 'Ossuary Depths', ' Lantern-lit catacombs leading toward the lower vaults.', 800, 600, 90, 300, 'Sunken Catacombs', 'ruins', 6, 'Hard', 0),
    (19, 'Runic Sanctum', 'Arcane chamber sealed by a shadow brazier matrix.', 800, 600, 400, 520, 'Sunken Catacombs', 'ruins', 7, 'Hard', 1),
    (20, 'Vault of Shadows', 'Forgotten treasury housing relics of the old dynasty.', 800, 600, 90, 300, 'Sunken Catacombs', 'ruins', 7, 'Hard', 0),

    -- Region 4: Frostpeak Mountains (21..27)
    (21, 'Snowdrift Pass', 'Expedition camp of Captain Vance at the foot of Frostpeak.', 800, 600, 400, 520, 'Frostpeak Mountains', 'frost', 7, 'Normal', 1),
    (22, 'Glacial Ridge', 'Wind-scoured ice ledges patrolled by frost stalkers.', 800, 600, 400, 520, 'Frostpeak Mountains', 'frost', 8, 'Hard', 0),
    (23, 'Icicle Cavern', 'Crystalline grotto containing resonant ice pillars.', 800, 600, 90, 300, 'Frostpeak Mountains', 'frost', 8, 'Hard', 0),
    (24, 'Frozen Lake', 'Slick mirror-ice expanse hiding cracked frost hazards.', 800, 600, 400, 520, 'Frostpeak Mountains', 'frost', 9, 'Hard', 0),
    (25, 'Frostwolf Den', 'Snowbound ravine prowled by alpha winter packs.', 800, 600, 90, 300, 'Frostpeak Mountains', 'frost', 9, 'Hard', 0),
    (26, 'Crystal Shrine', 'High mountain sanctuary humming with protective aurora magic.', 800, 600, 400, 520, 'Frostpeak Mountains', 'frost', 9, 'Hard', 1),
    (27, 'Frostgiant Hall', 'Colossal ice citadel ruled by Ymir the Frost Jarl.', 800, 600, 400, 520, 'Frostpeak Mountains', 'frost', 10, 'Hard', 0),

    -- Region 5: Sunscorch Sands (28..34)
    (28, 'Dune Sea Outpost', 'Sun-bleached border gate entering the golden wastes.', 800, 600, 90, 300, 'Sunscorch Sands', 'desert', 10, 'Hard', 0),
    (29, 'Mirage Oasis', 'Palm-shadedtrading haven of Zahir the Relic Scholar.', 800, 600, 400, 520, 'Sunscorch Sands', 'desert', 10, 'Safe', 1),
    (30, 'Sandstorm Canyon', 'Red sandstone gorge swept by scorching winds.', 800, 600, 90, 300, 'Sunscorch Sands', 'desert', 11, 'Hard', 0),
    (31, 'Sunken Obelisk', 'Half-buried monument inscribed with the Solar Riddle.', 800, 600, 400, 520, 'Sunscorch Sands', 'desert', 11, 'Hard', 0),
    (32, 'Scarab Tomb', 'Subterranean sandstone crypt crawling with gilded guardians.', 800, 600, 400, 90, 'Sunscorch Sands', 'desert', 12, 'Hard', 0),
    (33, 'Pharaoh''s Labyrinth', ' ceremonial chambers locked behind an Ankh brazier seal.', 800, 600, 90, 300, 'Sunscorch Sands', 'desert', 12, 'Hard', 0),
    (34, 'Solar Altar', 'Sun-drenched pyramid apex of Amun-Khet the Sun Pharaoh.', 800, 600, 400, 520, 'Sunscorch Sands', 'desert', 13, 'Nightmare', 1),

    -- Region 6: Mire of Whispers (35..40)
    (35, 'Bogwater Landing', 'Creaking boardwalks sinking into emerald marshland.', 800, 600, 400, 90, 'Mire of Whispers', 'swamp', 13, 'Hard', 0),
    (36, 'Weeping Willows', 'Misty bayou where toxic spores drift across dark water.', 800, 600, 90, 300, 'Mire of Whispers', 'swamp', 14, 'Hard', 0),
    (37, 'Venomfen Marsh', 'Bubbling acid pools guarded by amphibious predators.', 800, 600, 400, 90, 'Mire of Whispers', 'swamp', 14, 'Hard', 0),
    (38, 'Alchemist''s Hermitage', 'Lantern-lit sanctuary of Wren the Swamp Alchemist.', 800, 600, 90, 300, 'Mire of Whispers', 'swamp', 14, 'Safe', 1),
    (39, 'Sunken Bog Temple', 'Moss-choked ziggurat sealed by mire totem pillars.', 800, 600, 400, 520, 'Mire of Whispers', 'swamp', 15, 'Hard', 0),
    (40, 'Hydra''s Nest', 'Drowned caldera lair of the Venomscale Hydra.', 800, 600, 400, 520, 'Mire of Whispers', 'swamp', 16, 'Nightmare', 0),

    -- Region 7: Clockwork Bastion (41..46)
    (41, 'Gearwork Courtyard', 'Brass-paved entrance to the ancient mechanical fortress.', 800, 600, 90, 300, 'Clockwork Bastion', 'clockwork', 16, 'Hard', 1),
    (42, 'Steam Conduit', 'Pressurized corridors lined with hissing bronze pipes.', 800, 600, 90, 300, 'Clockwork Bastion', 'clockwork', 17, 'Hard', 0),
    (43, 'Foundry Floor', 'Master dwarven anvil where great weapons are tempered.', 800, 600, 400, 520, 'Clockwork Bastion', 'clockwork', 17, 'Hard', 0),
    (44, 'Chrono Gallery', 'Pendulum hall governed by a time-locked dial puzzle.', 800, 600, 90, 300, 'Clockwork Bastion', 'clockwork', 18, 'Hard', 0),
    (45, 'Grand Observatory', 'Celestial dome watched over by Archivist Orin.', 800, 600, 400, 520, 'Clockwork Bastion', 'clockwork', 18, 'Safe', 1),
    (46, 'Automaton Core', 'High-voltage reactor chamber of the Aegis Prime Titan.', 800, 600, 400, 520, 'Clockwork Bastion', 'clockwork', 19, 'Nightmare', 0),

    -- Region 8: Ashen Wastes (4, 47..50)
    (47, 'Caldera Approach', 'Scorched obsidian trail leading toward the volcanic citadel.', 800, 600, 90, 300, 'Ashen Wastes', 'volcanic', 19, 'Nightmare', 1),
    (48, 'Ashfall Basalt', 'Cinder fields patrolled by magma-forged sentries.', 800, 600, 90, 300, 'Ashen Wastes', 'volcanic', 19, 'Nightmare', 0),
    (49, 'Obsidian Bridge', 'Narrow volcanic span above rivers of molten rock.', 800, 600, 400, 520, 'Ashen Wastes', 'volcanic', 20, 'Nightmare', 0),
    (50, 'Magma Forges', 'Crucible hall sealed by an infernal brazier puzzle.', 800, 600, 90, 300, 'Ashen Wastes', 'volcanic', 20, 'Nightmare', 0),

    -- Region 9: Astral Sanctum (51..54)
    (51, 'Starfall Causeway', 'Luminous sky-bridge suspended beyond the mortal realm.', 800, 600, 400, 520, 'Astral Sanctum', 'astral', 22, 'Nightmare', 1),
    (52, 'Nebula Terrace', 'Floating crystal gardens patrolled by void weavers.', 800, 600, 90, 300, 'Astral Sanctum', 'astral', 23, 'Nightmare', 0),
    (53, 'Void Crucible', 'Starlit trial chamber holding the Constellation Riddle.', 800, 600, 400, 520, 'Astral Sanctum', 'astral', 24, 'Nightmare', 0),
    (54, 'Throne of Eternity', 'Apex of creation where the Astral Archon awaits.', 800, 600, 400, 520, 'Astral Sanctum', 'astral', 25, 'Nightmare', 0)
ON DUPLICATE KEY UPDATE
    region = VALUES(region),
    biome = VALUES(biome),
    width = VALUES(width),
    height = VALUES(height),
    recommended_level = VALUES(recommended_level),
    difficulty = VALUES(difficulty),
    has_waystone = VALUES(has_waystone);

-- 6. Expand Items Catalog (Materials first, then Potions, Weapons, Shields, Armors, Relics)
UPDATE items SET hp_restore = 35, price = 15, tier = 1, description = 'Restores 35 HP during exploration or combat.' WHERE id = 1;
UPDATE items SET type = 'material', tier = 1, price = 12, description = 'Condensed dark energy dropped by forest and ruin fiends. Used at the Forge.' WHERE id = 4;
UPDATE items SET type = 'material', tier = 3, price = 40, description = 'Resonant boss core prized by master blacksmiths for high-tier forging.' WHERE id = 5;
UPDATE items SET type = 'material', tier = 5, price = 65, description = 'Volcanic mark carried by Ashen Wastes elites. Used for late-game forging.' WHERE id = 6;

INSERT INTO items (id, name, type, description, hp_restore, attack_bonus, defence_bonus, hp_bonus, price, tier, upgrade_material_id) VALUES
    (7, 'Greater Elixir', 'potion', 'Alchemical draught restoring 120 HP.', 120, 0, 0, 0, 55, 3, NULL),
    (8, 'Astral Nectar', 'potion', 'Starlight infusion restoring 280 HP.', 280, 0, 0, 0, 140, 5, NULL),

    -- Materials (26..30)
    (26, 'Frost Crystal', 'material', 'Never-melting ice shard from Frostpeak Mountains.', 0, 0, 0, 0, 22, 2, NULL),
    (27, 'Sunstone Shard', 'material', 'Radiant desert gem from Sunscorch Sands.', 0, 0, 0, 0, 32, 3, NULL),
    (28, 'Venom Sac', 'material', 'Potent alchemical reagent harvested in the Mire of Whispers.', 0, 0, 0, 0, 42, 4, NULL),
    (29, 'Clockwork Gear', 'material', 'Precision brass mechanism salvaged from Clockwork Bastion.', 0, 0, 0, 0, 55, 5, NULL),
    (30, 'Astral Fragment', 'material', 'Crystallized starlight dropped in the Astral Sanctum.', 0, 0, 0, 0, 90, 6, NULL),

    -- Weapons (2, 9..13)
    (9, 'Iron Broadsword', 'weapon', 'Tempered steel blade favored by Watchtower captains.', 0, 12, 0, 0, 110, 2, 4),
    (10, 'Frostbite Blade', 'weapon', 'Rime-forged longsword that bites through heavy armor.', 0, 22, 2, 0, 260, 3, 26),
    (11, 'Sunfire Scimitar', 'weapon', 'Curved golden blade blazing with desert heat.', 0, 35, 3, 0, 520, 4, 27),
    (12, 'Clockwork Halberd', 'weapon', 'Steam-assisted polearm engineered for maximum impact.', 0, 50, 5, 0, 900, 5, 29),
    (13, 'Astral Greatsword', 'weapon', 'Starforged blade resonating with cosmic power.', 0, 72, 8, 25, 1600, 6, 30),

    -- Shields (3, 14..18)
    (14, 'Knight''s Kite Shield', 'shield', 'Reinforced iron shield bearing the royal crest.', 0, 0, 9, 15, 95, 2, 4),
    (15, 'Glacial Aegis', 'shield', 'Wall of enchanted permafrost that shrugs off heavy blows.', 0, 0, 16, 35, 240, 3, 26),
    (16, 'Scarab Bulwark', 'shield', 'Gilded pharaonic shield warded by ancient glyphs.', 0, 2, 25, 60, 480, 4, 27),
    (17, 'Obsidian Tower Shield', 'shield', 'Volcanic glass bulwark impervious to dragonfire.', 0, 3, 36, 95, 860, 5, 6),
    (18, 'Celestial Ward', 'shield', 'Aegis of pure starlight guarding heroes of legend.', 0, 6, 50, 145, 1500, 6, 30),

    -- Armors (19..22)
    (19, 'Traveler''s Tunic', 'armor', 'Sturdy padded leather coat for frontier exploration.', 0, 0, 3, 25, 45, 1, 4),
    (20, 'Ranger Chainmail', 'armor', 'Light interwoven mail worn by northern scouts.', 0, 2, 9, 55, 180, 2, 26),
    (21, 'Runic Plate', 'armor', 'Engraved battle plate bolstered by sanctum wards.', 0, 4, 18, 115, 460, 4, 28),
    (22, 'Dragonscale Mail', 'armor', 'Legendary volcanic armor forged from drake scales.', 0, 8, 32, 200, 1250, 6, 6),

    -- Relics (23..25)
    (23, 'Emerald Signet', 'relic', 'Heirloom ring blessing the wearer with vitality and poise.', 0, 4, 3, 20, 150, 2, 4),
    (24, 'Sunstone Amulet', 'relic', 'Talisman of the Mirage Oasis radiating fierce vigor.', 0, 10, 8, 55, 540, 4, 27),
    (25, 'Chrono Core Charm', 'relic', 'Miniature clockwork dynamo accelerating combat reflexes.', 0, 18, 14, 95, 1100, 5, 29)
ON DUPLICATE KEY UPDATE
    type = VALUES(type),
    description = VALUES(description),
    hp_restore = VALUES(hp_restore),
    attack_bonus = VALUES(attack_bonus),
    defence_bonus = VALUES(defence_bonus),
    hp_bonus = VALUES(hp_bonus),
    price = VALUES(price),
    tier = VALUES(tier),
    upgrade_material_id = VALUES(upgrade_material_id);

UPDATE items SET tier = 1, upgrade_material_id = 4, description = 'Basic training blade. Can be upgraded at the Blacksmith Forge.' WHERE id = 2;
UPDATE items SET tier = 1, upgrade_material_id = 4, description = 'Light oak buckler. Can be upgraded at the Blacksmith Forge.' WHERE id = 3;

-- Deduplicate any stacked equipment rows in `inventory` by converting extra duplicate copies into upgrade levels!
UPDATE inventory inv
INNER JOIN items i ON i.id = inv.item_id
SET inv.upgrade_level = LEAST(10, inv.upgrade_level + GREATEST(0, inv.quantity - 1)),
    inv.quantity = 1
WHERE i.type IN ('weapon', 'shield', 'armor', 'relic') AND inv.quantity > 1;

-- 7. Update existing monsters & populate rich regional monster roster with AI archetypes
UPDATE monsters SET ai_type = 'patrol', is_boss = 0, drop_item_id = 4, drop_chance = 35 WHERE id = 1;
UPDATE monsters SET ai_type = 'boss', is_boss = 1, drop_item_id = 4, drop_chance = 100 WHERE id = 2;
UPDATE monsters SET ai_type = 'boss', is_boss = 1, drop_item_id = 5, drop_chance = 100 WHERE id = 3;
UPDATE monsters SET ai_type = 'ranged', is_boss = 0 WHERE id = 4;
UPDATE monsters SET ai_type = 'guardian', is_boss = 0 WHERE id = 5;
UPDATE monsters SET ai_type = 'boss', is_boss = 1, drop_item_id = 5, drop_chance = 100 WHERE id = 6;
UPDATE monsters SET ai_type = 'guardian', is_boss = 0 WHERE id = 7;
UPDATE monsters SET ai_type = 'stalker', is_boss = 0 WHERE id = 8;
UPDATE monsters SET ai_type = 'boss', is_boss = 1, drop_item_id = 6, drop_chance = 100 WHERE id = 9;

INSERT INTO monsters (id, map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance, ai_type, is_boss) VALUES
    -- Heartland & Shadow Wilds
    (10, 6, 'Meadow Hornet', 28, 7, 2, 22, 14, 4, 30, 'stalker', 0),
    (11, 7, 'River Snapper', 40, 8, 4, 28, 18, 4, 35, 'guardian', 0),
    (12, 10, 'Thorn Stalker', 52, 11, 4, 38, 24, 4, 45, 'stalker', 0),
    (13, 11, 'Sporeling Mystic', 48, 12, 3, 42, 26, 4, 50, 'ranged', 0),
    (14, 13, 'Canopy Weaver', 64, 14, 5, 50, 30, 4, 50, 'stalker', 0),
    (15, 14, 'Forest Brigand', 72, 15, 6, 58, 38, 4, 55, 'patrol', 0),
    (16, 15, 'Elder Thornback', 155, 18, 8, 140, 120, 5, 100, 'boss', 1),

    -- Sunken Catacombs
    (17, 16, 'Crypt Cultist', 88, 17, 6, 95, 44, 4, 60, 'ranged', 0),
    (18, 18, 'Bone Revenant', 105, 19, 8, 115, 52, 4, 65, 'stalker', 0),

    -- Frostpeak Mountains
    (19, 22, 'Frost Wolf', 125, 22, 9, 135, 60, 26, 65, 'stalker', 0),
    (20, 23, 'Rime Wraith', 118, 24, 8, 145, 64, 26, 70, 'ranged', 0),
    (21, 24, 'Glacial Golem', 155, 25, 13, 165, 74, 26, 75, 'guardian', 0),
    (22, 27, 'Ymir the Frost Jarl', 310, 30, 14, 320, 260, 5, 100, 'boss', 1),

    -- Sunscorch Sands
    (23, 28, 'Dune Scorpion', 165, 29, 12, 190, 84, 27, 65, 'stalker', 0),
    (24, 30, 'Mirage Djinn', 158, 32, 11, 205, 92, 27, 70, 'ranged', 0),
    (25, 32, 'Gilded Anubite', 195, 34, 16, 230, 105, 27, 75, 'guardian', 0),
    (26, 34, 'Amun-Khet the Sun Pharaoh', 430, 39, 18, 480, 380, 5, 100, 'boss', 1),

    -- Mire of Whispers
    (27, 35, 'Bog Lurker', 225, 38, 16, 265, 118, 28, 65, 'stalker', 0),
    (28, 36, 'Plague Witch', 210, 42, 15, 285, 128, 28, 70, 'ranged', 0),
    (29, 39, 'Mire Shambler', 265, 43, 21, 310, 140, 28, 75, 'guardian', 0),
    (30, 40, 'Venomscale Hydra', 580, 49, 23, 680, 520, 5, 100, 'boss', 1),

    -- Clockwork Bastion
    (31, 41, 'Brass Automaton', 300, 48, 24, 360, 165, 29, 70, 'patrol', 0),
    (32, 42, 'Arcane Turret Drone', 275, 53, 20, 385, 175, 29, 75, 'ranged', 0),
    (33, 44, 'Chrono Knight', 345, 55, 27, 420, 195, 29, 80, 'guardian', 0),
    (34, 46, 'Aegis Prime Titan', 760, 62, 30, 950, 740, 5, 100, 'boss', 1),

    -- Ashen Wastes additions
    (35, 48, 'Cinder Hound', 370, 60, 25, 460, 215, 6, 75, 'stalker', 0),
    (36, 50, 'Pyromancer Acolyte', 350, 65, 23, 490, 230, 6, 80, 'ranged', 0),

    -- Astral Sanctum
    (37, 51, 'Starlight Lancer', 440, 72, 32, 620, 290, 30, 75, 'stalker', 0),
    (38, 52, 'Void Weaver', 410, 78, 29, 660, 310, 30, 80, 'ranged', 0),
    (39, 53, 'Celestial Arbiter', 510, 82, 38, 740, 350, 30, 85, 'guardian', 0),
    (40, 54, 'Astral Archon', 1150, 94, 44, 1800, 1500, 30, 100, 'boss', 1)
ON DUPLICATE KEY UPDATE
    map_id = VALUES(map_id),
    name = VALUES(name),
    hp = VALUES(hp),
    attack = VALUES(attack),
    defence = VALUES(defence),
    xp_reward = VALUES(xp_reward),
    gold_reward = VALUES(gold_reward),
    drop_item_id = VALUES(drop_item_id),
    drop_chance = VALUES(drop_chance),
    ai_type = VALUES(ai_type),
    is_boss = VALUES(is_boss);

-- 8. Expand Quests Chain (9 Progressive Regional Quests)
INSERT INTO quests (id, title, description, target_monster_id, target_count, xp_reward, gold_reward, reward_item_id) VALUES
    (1, 'Pembersihan Hutan', 'Defeat 3 Forest Slimes in Shadow Forest.', 1, 3, 80, 50, 1),
    (2, 'Heart of the Wilds', 'Defeat Elder Thornback in Ancient Treant Grove.', 16, 1, 180, 140, 19),
    (3, 'Warden of the Ruins', 'Defeat the Ruins Warden in Dark Ruins.', 6, 1, 280, 220, 7),
    (4, 'Wrath of Frostpeak', 'Defeat Ymir the Frost Jarl in Frostgiant Hall.', 22, 1, 450, 340, 26),
    (5, 'Curse of the Sun King', 'Defeat Amun-Khet in Solar Altar.', 26, 1, 650, 500, 27),
    (6, 'Scourge of the Mire', 'Defeat the Venomscale Hydra in Hydra''s Nest.', 30, 1, 900, 700, 8),
    (7, 'The Clockwork Heart', 'Defeat Aegis Prime Titan in Automaton Core.', 34, 1, 1200, 950, 29),
    (8, 'Fall of the Regent', 'Defeat the Infernal Regent in Ashen Citadel.', 9, 1, 1600, 1300, 6),
    (9, 'Crown of Eternity', 'Defeat the Astral Archon in Throne of Eternity.', 40, 1, 2800, 2500, 30)
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    description = VALUES(description),
    target_monster_id = VALUES(target_monster_id),
    target_count = VALUES(target_count),
    xp_reward = VALUES(xp_reward),
    gold_reward = VALUES(gold_reward),
    reward_item_id = VALUES(reward_item_id);

-- 9. Backfill `player_discoveries` for existing characters (Emerald Village + their current map)
INSERT IGNORE INTO player_discoveries (character_id, map_id)
SELECT character_id, 1 FROM player_progress;

INSERT IGNORE INTO player_discoveries (character_id, map_id)
SELECT character_id, current_map_id FROM player_progress WHERE current_map_id IS NOT NULL;
