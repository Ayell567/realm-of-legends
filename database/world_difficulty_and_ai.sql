-- Realm of Legends — Progressive 15-World Difficulty Escalation & New World 15 Roster
-- Idempotent migration ensuring every next world has strictly tougher HP, stronger Attack,
-- and harder Defence (including fixing legacy Ashen Wastes / Infernal Regent stats),
-- plus adding 2 new Sanctuary of Nowhere roaming monsters (#73 Origami Executioner, #74 Porcelain Hollow).

START TRANSACTION;

-- ============================================================
-- STAGE 1: STRICT WORLD-TO-WORLD ESCALATION (W2 -> W9)
-- ============================================================

-- W2: Shadow Wilds
UPDATE monsters SET hp = 85,  attack = 13, defence = 5  WHERE id = 2;  -- Wild Goblin (Boss)
UPDATE monsters SET hp = 210, attack = 22, defence = 10 WHERE id = 16; -- Elder Thornback (Boss)

-- W3: Sunken Catacombs
UPDATE monsters SET hp = 105, attack = 19, defence = 7  WHERE id = 4;  -- Shadow Skeleton
UPDATE monsters SET hp = 135, attack = 23, defence = 10 WHERE id = 5;  -- Dark Golem
UPDATE monsters SET hp = 118, attack = 21, defence = 8  WHERE id = 17; -- Crypt Cultist
UPDATE monsters SET hp = 132, attack = 24, defence = 9  WHERE id = 18; -- Bone Revenant
UPDATE monsters SET hp = 195, attack = 25, defence = 11 WHERE id = 3;  -- Shadow Knight (Boss)
UPDATE monsters SET hp = 340, attack = 31, defence = 14 WHERE id = 6;  -- Ruins Warden (Boss)

-- W4: Frostpeak Mountains
UPDATE monsters SET hp = 175, attack = 29, defence = 11 WHERE id = 19; -- Frost Wolf
UPDATE monsters SET hp = 165, attack = 32, defence = 10 WHERE id = 20; -- Rime Wraith
UPDATE monsters SET hp = 215, attack = 34, defence = 16 WHERE id = 21; -- Glacial Golem
UPDATE monsters SET hp = 500, attack = 43, defence = 19 WHERE id = 22; -- Ymir the Frost Jarl (Boss)

-- W5: Sunscorch Sands
UPDATE monsters SET hp = 248, attack = 39, defence = 15 WHERE id = 23; -- Dune Scorpion
UPDATE monsters SET hp = 235, attack = 43, defence = 14 WHERE id = 24; -- Mirage Djinn
UPDATE monsters SET hp = 295, attack = 46, defence = 20 WHERE id = 25; -- Gilded Anubite
UPDATE monsters SET hp = 700, attack = 56, defence = 25 WHERE id = 26; -- Amun-Khet the Sun Pharaoh (Boss)

-- W6: Mire of Whispers
UPDATE monsters SET hp = 342, attack = 51, defence = 19 WHERE id = 27; -- Bog Lurker
UPDATE monsters SET hp = 325, attack = 56, defence = 18 WHERE id = 28; -- Plague Witch
UPDATE monsters SET hp = 400, attack = 59, defence = 25 WHERE id = 29; -- Mire Shambler
UPDATE monsters SET hp = 940, attack = 70, defence = 31 WHERE id = 30; -- Venomscale Hydra (Boss)

-- W7: Clockwork Bastion
UPDATE monsters SET hp = 455,  attack = 64, defence = 26 WHERE id = 31; -- Brass Automaton
UPDATE monsters SET hp = 430,  attack = 70, defence = 24 WHERE id = 32; -- Arcane Turret Drone
UPDATE monsters SET hp = 520,  attack = 73, defence = 31 WHERE id = 33; -- Chrono Knight
UPDATE monsters SET hp = 1240, attack = 86, defence = 39 WHERE id = 34; -- Aegis Prime Titan (Boss)

-- W8: Ashen Wastes (fixed legacy stats!)
UPDATE monsters SET hp = 610,  attack = 82,  defence = 35, xp_reward = 155, gold_reward = 130 WHERE id = 7;  -- Ashen Sentinel
UPDATE monsters SET hp = 640,  attack = 86,  defence = 32, xp_reward = 165, gold_reward = 140 WHERE id = 8;  -- Magma Wyrm
UPDATE monsters SET hp = 560,  attack = 78,  defence = 30, xp_reward = 145, gold_reward = 120 WHERE id = 35; -- Cinder Hound
UPDATE monsters SET hp = 680,  attack = 90,  defence = 36, xp_reward = 175, gold_reward = 150 WHERE id = 36; -- Pyromancer Acolyte
UPDATE monsters SET hp = 1620, attack = 106, defence = 48, xp_reward = 460, gold_reward = 520 WHERE id = 9;  -- Infernal Regent (Boss)

-- W9: Astral Sanctum
UPDATE monsters SET hp = 780,  attack = 100, defence = 40 WHERE id = 37; -- Starlight Lancer
UPDATE monsters SET hp = 740,  attack = 106, defence = 38 WHERE id = 38; -- Void Weaver
UPDATE monsters SET hp = 890,  attack = 112, defence = 45 WHERE id = 39; -- Celestial Arbiter
UPDATE monsters SET hp = 2300, attack = 136, defence = 62, xp_reward = 900, gold_reward = 1100 WHERE id = 40; -- Astral Archon (Boss)

-- ============================================================
-- STAGE 2: BOOSTED BASE CURVE (W10 -> W15)
-- ============================================================

-- W10: Eclipse Crossroads
UPDATE monsters SET hp = 1140, attack = 124, defence = 50 WHERE id = 41; -- Dusk Stalker
UPDATE monsters SET hp = 1220, attack = 132, defence = 53 WHERE id = 42; -- Eclipse Herald
UPDATE monsters SET hp = 1450, attack = 136, defence = 60 WHERE id = 43; -- Shard Golem
UPDATE monsters SET hp = 1050, attack = 120, defence = 48 WHERE id = 44; -- Twilight Wisp
UPDATE monsters SET hp = 1320, attack = 142, defence = 56 WHERE id = 45; -- Umbral Duelist
UPDATE monsters SET hp = 3200, attack = 185, defence = 80 WHERE id = 46; -- Eclipse Sentinel (Boss)

-- W11: Crimson Labyrinth
UPDATE monsters SET hp = 1720, attack = 164, defence = 66 WHERE id = 47; -- Mirror Phantom
UPDATE monsters SET hp = 1840, attack = 172, defence = 69 WHERE id = 48; -- Scarlet Marionette
UPDATE monsters SET hp = 1940, attack = 180, defence = 72 WHERE id = 49; -- Glass Harlequin
UPDATE monsters SET hp = 2150, attack = 185, defence = 78 WHERE id = 50; -- Bloodmarble Guard
UPDATE monsters SET hp = 1650, attack = 158, defence = 64 WHERE id = 51; -- Prism Mimic
UPDATE monsters SET hp = 5000, attack = 242, defence = 104 WHERE id = 52; -- Vexis, The Mirror Jester (Boss)

-- W12: Abyssal Neon Reef
UPDATE monsters SET hp = 2580, attack = 210, defence = 84 WHERE id = 53; -- Neon Angler
UPDATE monsters SET hp = 2940, attack = 222, defence = 92 WHERE id = 54; -- Coral Leviathan
UPDATE monsters SET hp = 2720, attack = 226, defence = 86 WHERE id = 55; -- Biolume Siren
UPDATE monsters SET hp = 3100, attack = 235, defence = 96 WHERE id = 56; -- Trench Stalker
UPDATE monsters SET hp = 2450, attack = 204, defence = 82 WHERE id = 57; -- Abyssal Jelly
UPDATE monsters SET hp = 7500, attack = 308, defence = 132 WHERE id = 58; -- Charybdis, The Lantern Kraken (Boss)

-- W13: Iron Skyforge
UPDATE monsters SET hp = 3550, attack = 262, defence = 104 WHERE id = 59; -- Storm Valet
UPDATE monsters SET hp = 4150, attack = 280, defence = 116 WHERE id = 60; -- Thunder Knight
UPDATE monsters SET hp = 3850, attack = 290, defence = 110 WHERE id = 61; -- Dynamo Archon
UPDATE monsters SET hp = 4400, attack = 298, defence = 120 WHERE id = 62; -- Skyforge Dragoon
UPDATE monsters SET hp = 4050, attack = 286, defence = 114 WHERE id = 63; -- Gilded Valkyrie
UPDATE monsters SET hp = 10800, attack = 385, defence = 164 WHERE id = 64; -- Valkyrion, The Storm Seraph (Boss)

-- W14: Porcelain Gardens
UPDATE monsters SET hp = 4950, attack = 328, defence = 128 WHERE id = 65; -- Cracked Figurine
UPDATE monsters SET hp = 5350, attack = 345, defence = 134 WHERE id = 66; -- Silk Puppeteer
UPDATE monsters SET hp = 6000, attack = 358, defence = 146 WHERE id = 67; -- Musicbox Automaton
UPDATE monsters SET hp = 5580, attack = 364, defence = 138 WHERE id = 68; -- Porcelain Duelist
UPDATE monsters SET hp = 5820, attack = 372, defence = 142 WHERE id = 69; -- Ivory Widow
UPDATE monsters SET hp = 15500, attack = 475, defence = 202 WHERE id = 70; -- Mademoiselle Vitra, The Porcelain Empress (Boss)

-- W15: Sanctuary of Nowhere (plus 2 new elite foes!)
UPDATE monsters SET hp = 6800,  attack = 410, defence = 158, xp_reward = 1250, gold_reward = 1800, drop_item_id = 39, drop_chance = 55 WHERE id = 71; -- Rainborn Shade
UPDATE monsters SET hp = 24000, attack = 560, defence = 245, xp_reward = 7500, gold_reward = 18000 WHERE id = 72; -- Hirono, The Little Nowhere King (Final Boss)

INSERT INTO monsters (id, map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance, ai_type, is_boss) VALUES
(73, 82, 'Origami Executioner', 7300, 435, 165, 1380, 1980, 39, 58, 'ranged', 0),
(74, 83, 'Porcelain Hollow', 8100, 448, 182, 1480, 2150, 39, 60, 'guardian', 0)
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

COMMIT;
