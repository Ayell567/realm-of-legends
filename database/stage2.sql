-- Realm of Legends — Stage 2: The Shattered Beyond
-- Idempotent migration adding 30 new maps (#55-#84), 28 new items (#35-#62),
-- 32 new monsters (#41-#72) including 6 unique Stage 2 bosses (Final Boss #72 Hirono),
-- and 6 Stage 2 regional quests (#10-#15).

START TRANSACTION;

-- ============================================================
-- 1. 30 NEW STAGE 2 MAPS (IDs 55..84) ACROSS 6 NEW REGIONS
-- ============================================================
INSERT INTO maps (id, name, description, width, height, spawn_x, spawn_y, region, biome, recommended_level, difficulty, has_waystone) VALUES
-- Region 10: Eclipse Crossroads (55..59)
(55, 'Eclipse Crossroads', 'A twilight plaza bathed in gold and violet light, where travelers prepare for the Shattered Beyond.', 800, 600, 120, 300, 'Eclipse Crossroads', 'eclipse', 26, 'Safe', 1),
(56, 'Obsidian Span', 'A fractured bridge of mirrored stone suspended over an endless eclipse.', 800, 600, 400, 300, 'Eclipse Crossroads', 'eclipse', 27, 'Hard', 0),
(57, 'Twilight Promenade', 'Ancient lanterns burn with silver flames along a silent avenue of broken sundials.', 800, 600, 400, 300, 'Eclipse Crossroads', 'eclipse', 28, 'Hard', 0),
(58, 'Shards of Dusk', 'Shattered monoliths drift silently above jagged rings of shadow glass.', 800, 600, 400, 300, 'Eclipse Crossroads', 'eclipse', 29, 'Hard', 0),
(59, 'Eclipse Gatehouse', 'The outer sanctum guarded by the half-masked Eclipse Sentinel.', 800, 600, 400, 300, 'Eclipse Crossroads', 'eclipse', 30, 'Nightmare', 0),

-- Region 11: Crimson Labyrinth (60..64)
(60, 'Hall of Fractured Glass', 'Countless crimson mirrors reflect echoes of heroes who walked here before.', 800, 600, 400, 300, 'Crimson Labyrinth', 'labyrinth', 31, 'Hard', 1),
(61, 'Scarlet Corridor', 'Bloodmarble arches curve into impossible angles soaked in rose lantern light.', 800, 600, 400, 300, 'Crimson Labyrinth', 'labyrinth', 32, 'Hard', 0),
(62, 'Mirror Atrium', 'A glittering dome of illusions hiding an ancient prism riddle.', 800, 600, 400, 300, 'Crimson Labyrinth', 'labyrinth', 33, 'Nightmare', 0),
(63, 'Bloodmarble Gallery', 'Silent velvet banners frame gilded mirrors pulsing with trapped laughter.', 800, 600, 400, 300, 'Crimson Labyrinth', 'labyrinth', 35, 'Nightmare', 0),
(64, 'Jester''s Stage', 'A grand circular theater where Vexis, The Mirror Jester performs his deadly act.', 800, 600, 400, 300, 'Crimson Labyrinth', 'labyrinth', 36, 'Nightmare', 0),

-- Region 12: Abyssal Neon Reef (65..69)
(65, 'Bioluminescent Drop', 'Glowing cyan tides sweep past sunken arches deep beneath the astral sea.', 800, 600, 400, 300, 'Abyssal Neon Reef', 'reef', 37, 'Hard', 1),
(66, 'Coral Trench', 'Electric anemones sway violently in the crushing currents of the deep.', 800, 600, 400, 300, 'Abyssal Neon Reef', 'reef', 38, 'Nightmare', 0),
(67, 'Sunken Lantern Cove', 'Drifting angler lights guide bold explorers toward submerged relics.', 800, 600, 400, 300, 'Abyssal Neon Reef', 'reef', 39, 'Nightmare', 0),
(68, 'Abyssal Undertow', 'Cracked sea-glass pillars hum with distant leviathan songs.', 800, 600, 400, 300, 'Abyssal Neon Reef', 'reef', 41, 'Nightmare', 0),
(69, 'Kraken''s Maw', 'A vast drowned amphitheater lit by Charybdis, The Lantern Kraken.', 800, 600, 400, 300, 'Abyssal Neon Reef', 'reef', 42, 'Nightmare', 0),

-- Region 13: Iron Skyforge (70..74)
(70, 'Thunder Rail Station', 'Golden steel rails cut through storm clouds above the roaring skyforge.', 800, 600, 400, 300, 'Iron Skyforge', 'skyforge', 43, 'Hard', 1),
(71, 'Gilded Cloudbridge', 'Lightning arcs between suspended copper towers high above the clouds.', 800, 600, 400, 300, 'Iron Skyforge', 'skyforge', 44, 'Nightmare', 0),
(72, 'Tempest Dynamo', 'Humming storm turbines fuel the celestial foundry with endless thunder.', 800, 600, 400, 300, 'Iron Skyforge', 'skyforge', 45, 'Nightmare', 0),
(73, 'Celestial Crucible', 'Molten starlight pours through winged channels lined with ancient armor.', 800, 600, 400, 300, 'Iron Skyforge', 'skyforge', 47, 'Nightmare', 0),
(74, 'Aerie of Six Wings', 'A storm-crowned summit where Valkyrion, The Storm Seraph stands sentinel.', 800, 600, 400, 300, 'Iron Skyforge', 'skyforge', 48, 'Nightmare', 0),

-- Region 14: Porcelain Gardens (75..79)
(75, 'Porcelain Conservatory', 'A serene sanctuary of white ceramic blooms and gentle music-box chimes.', 800, 600, 400, 300, 'Porcelain Gardens', 'porcelain', 49, 'Safe', 1),
(76, 'Musicbox Courtyard', 'Rotating brass keys wind delicate lullabies beneath cracked ivory arches.', 800, 600, 400, 300, 'Porcelain Gardens', 'porcelain', 50, 'Nightmare', 0),
(77, 'Marionette Walk', 'Crimson silk threads descend from unseen heights across quiet cobblestones.', 800, 600, 400, 300, 'Porcelain Gardens', 'porcelain', 52, 'Nightmare', 0),
(78, 'Clockwork Dollhouse', 'A labyrinthine parlor of gilded teacups, painted masks, and silent watchers.', 800, 600, 400, 300, 'Porcelain Gardens', 'porcelain', 53, 'Nightmare', 0),
(79, 'Empress''s Parlor', 'The gilded salon ruled by Mademoiselle Vitra, The Porcelain Empress.', 800, 600, 400, 300, 'Porcelain Gardens', 'porcelain', 55, 'Nightmare', 0),

-- Region 15: Sanctuary of Nowhere (80..84)
(80, 'Rain-Streaked Threshold', 'Soft rain drifts across a quiet monochrome street lit by warm paper lanterns.', 800, 600, 400, 300, 'Sanctuary of Nowhere', 'nowhere', 56, 'Nightmare', 1),
(81, 'Lantern Alley', 'Paper birds float silently past wooden shutters and amber glows.', 800, 600, 400, 300, 'Sanctuary of Nowhere', 'nowhere', 58, 'Nightmare', 0),
(82, 'Origami Overpass', 'Folded paper cranes carry whispers of forgotten seasons across the mist.', 800, 600, 400, 300, 'Sanctuary of Nowhere', 'nowhere', 60, 'Nightmare', 0),
(83, 'Hall of Silent Memories', 'Weathered cardboard crowns and porcelain masks rest beneath drifting raindrops.', 800, 600, 400, 300, 'Sanctuary of Nowhere', 'nowhere', 62, 'Nightmare', 0),
(84, 'The Paper Throne', 'A poetic sky of drifting origami where Hirono, The Little Nowhere King waits alone.', 800, 600, 400, 300, 'Sanctuary of Nowhere', 'nowhere', 65, 'Nightmare', 0)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    spawn_x = VALUES(spawn_x),
    spawn_y = VALUES(spawn_y),
    region = VALUES(region),
    biome = VALUES(biome),
    recommended_level = VALUES(recommended_level),
    difficulty = VALUES(difficulty),
    has_waystone = VALUES(has_waystone);

-- ============================================================
-- 2. 28 NEW STAGE 2 ITEMS (IDs 35..62)
-- ============================================================
-- 5 Forge Materials (35..39)
INSERT INTO items (id, name, type, description, hp_restore, mp_restore, buff_type, attack_bonus, defence_bonus, hp_bonus, price, tier, upgrade_material_id) VALUES
(35, 'Eclipse Shard', 'material', 'Twilight crystal condensed from the Eclipse Crossroads. Required for Tier 7 & +11..+15 forging.', 0, 0, NULL, 0, 0, 0, 0, 7, NULL),
(36, 'Abyssal Pearl', 'material', 'Luminous deep-sea pearl pulsing with neon current. Used in high-tier forging and alchemy.', 0, 0, NULL, 0, 0, 0, 0, 8, NULL),
(37, 'Seraph Feather', 'material', 'Charged golden plume from the Iron Skyforge. Required for Tier 8 forging.', 0, 0, NULL, 0, 0, 0, 0, 8, NULL),
(38, 'Porcelain Fragment', 'material', 'Hairline-cracked ceramic shard brimming with memory. Required for Tier 9 forging.', 0, 0, NULL, 0, 0, 0, 0, 9, NULL),
(39, 'Origami Soul', 'material', 'A delicate folded spirit dropped in the Sanctuary of Nowhere. Required for Tier 10 forging.', 0, 0, NULL, 0, 0, 0, 0, 10, NULL),

-- 3 Luxury Elixirs (40..42)
(40, 'Transcendent Elixir', 'potion', 'Luxury draught restoring 1,500 HP and 300 MP instantly.', 1500, 300, NULL, 0, 0, 0, 1200, 7, NULL),
(41, 'Sovereign Fury Tonic', 'potion', 'Restores 600 HP, 120 MP, and surges Attack by +30% for 3 turns.', 600, 120, 'fury', 0, 0, 0, 1800, 8, NULL),
(42, 'Porcelain Ward Vial', 'potion', 'Restores 750 HP, 150 MP, and erects a 75-HP Shield Barrier.', 750, 150, 'barrier', 0, 0, 0, 2200, 9, NULL),

-- Tier 7 — Eclipse Gear (43..46)
(43, 'Eclipse Katana', 'weapon', 'Twin-edged twilight blade forged from fallen eclipse shards.', 0, 0, NULL, 120, 12, 80, 6500, 7, 35),
(44, 'Mirror Guard', 'shield', 'Polished scarlet-silver bulwark deflecting illusion and steel alike.', 0, 0, NULL, 10, 85, 300, 5800, 7, 35),
(45, 'Phantom Silk Cloak', 'armor', 'Weightless cloak woven from twilight shadows.', 0, 0, NULL, 14, 65, 420, 6200, 7, 35),
(46, 'Void Heart Relic', 'relic', 'Pulsing twilight core amplifying every strike.', 0, 0, NULL, 38, 28, 220, 5000, 7, 35),

-- Tier 8 — Seraphic Gear (47..50)
(47, 'Stormforged Greatspear', 'weapon', 'Crackling lance tempered inside the Celestial Crucible.', 0, 0, NULL, 185, 18, 140, 15500, 8, 37),
(48, 'Aegis of Six Wings', 'shield', 'Golden seraphic shield humming with storm energy.', 0, 0, NULL, 16, 130, 520, 14000, 8, 37),
(49, 'Celestial Stormplate', 'armor', 'Layered skyforge plate veined with azure lightning.', 0, 0, NULL, 22, 95, 680, 16800, 8, 37),
(50, 'Tears of Eternity', 'relic', 'Crystallized raindrop radiating relentless storm power.', 0, 0, NULL, 62, 45, 380, 12500, 8, 37),

-- Tier 9 — Porcelain Gear (51..54)
(51, 'Blade of Broken Memories', 'weapon', 'Ivory-hilted greatsword mended with glowing gold kintsugi seams.', 0, 0, NULL, 270, 28, 240, 32000, 9, 38),
(52, 'Porcelain Bastion', 'shield', 'Impossibly resilient ceramic tower shield graced with filigree.', 0, 0, NULL, 24, 185, 850, 28500, 9, 38),
(53, 'Mantle of the Forgotten', 'armor', 'Regal antique coat stitched with memories of lost kings.', 0, 0, NULL, 40, 135, 1050, 35000, 9, 38),
(54, 'Origami Crown Relic', 'relic', 'A folded paper crown pulsing with defiant majesty.', 0, 0, NULL, 95, 70, 600, 26000, 9, 38),

-- Tier 10 — Nowhere Vault Gear (55..58)
(55, 'Nowhere''s Edge', 'weapon', 'Sovereign relic blade carved from stillness between worlds.', 0, 0, NULL, 380, 40, 450, 58000, 10, 39),
(56, 'Aegis of Silence', 'shield', 'Unbreakable barrier that swallows even the fiercest Paper Storm.', 0, 0, NULL, 35, 240, 1250, 52000, 10, 39),
(57, 'Greatcoat of the Little King', 'armor', 'Patched olive-charcoal greatcoat carrying extraordinary quiet strength.', 0, 0, NULL, 55, 190, 1550, 62000, 10, 39),
(58, 'Crown of Nowhere', 'relic', 'The ultimate trophy of Stage 2 — grants immense attack, defence, and vitality.', 0, 0, NULL, 140, 110, 900, 65000, 10, 39),

-- Bonus Exotic Luxury Gear (59..62)
(59, 'Jester''s Mirrorblade', 'weapon', 'Asymmetric harlequin sabre gleaming with crimson reflection.', 0, 0, NULL, 142, 16, 110, 8800, 7, 35),
(60, 'Lantern Trident', 'weapon', 'Neon-lit trident dredged from Kraken''s Maw.', 0, 0, NULL, 156, 10, 130, 9500, 7, 36),
(61, 'Kintsugi Bulwark', 'shield', 'Cracked abyssal shield sealed with molten gold.', 0, 0, NULL, 20, 152, 690, 21000, 8, 36),
(62, 'Paper Lantern Charm', 'relic', 'Warm glowing lantern that calms the storm and sharpens resolve.', 0, 0, NULL, 118, 86, 740, 42000, 9, 38)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    type = VALUES(type),
    description = VALUES(description),
    hp_restore = VALUES(hp_restore),
    mp_restore = VALUES(mp_restore),
    buff_type = VALUES(buff_type),
    attack_bonus = VALUES(attack_bonus),
    defence_bonus = VALUES(defence_bonus),
    hp_bonus = VALUES(hp_bonus),
    price = VALUES(price),
    tier = VALUES(tier),
    upgrade_material_id = VALUES(upgrade_material_id);

-- ============================================================
-- 3. 32 NEW STAGE 2 MONSTERS (IDs 41..72) INCL. 6 UNIQUE BOSSES
-- ============================================================
INSERT INTO monsters (id, map_id, name, hp, attack, defence, xp_reward, gold_reward, drop_item_id, drop_chance, ai_type, is_boss) VALUES
-- W10: Eclipse Crossroads (41..46)
(41, 56, 'Dusk Stalker', 680, 78, 32, 220, 260, 35, 38, 'stalker', 0),
(42, 57, 'Eclipse Herald', 740, 84, 36, 240, 290, 35, 42, 'ranged', 0),
(43, 58, 'Shard Golem', 880, 88, 44, 270, 320, 35, 45, 'guardian', 0),
(44, 56, 'Twilight Wisp', 620, 82, 28, 210, 250, 35, 35, 'patrol', 0),
(45, 58, 'Umbral Duelist', 810, 96, 38, 280, 340, 35, 44, 'stalker', 0),
(46, 59, 'Eclipse Sentinel', 1800, 135, 60, 650, 950, 35, 100, 'boss', 1),

-- W11: Crimson Labyrinth (47..52)
(47, 60, 'Mirror Phantom', 980, 104, 44, 320, 390, 35, 42, 'stalker', 0),
(48, 61, 'Scarlet Marionette', 1050, 110, 48, 345, 420, 35, 45, 'ranged', 0),
(49, 62, 'Glass Harlequin', 1120, 118, 50, 370, 460, 35, 48, 'stalker', 0),
(50, 63, 'Bloodmarble Guard', 1320, 122, 60, 410, 500, 35, 48, 'guardian', 0),
(51, 61, 'Prism Mimic', 1090, 116, 46, 360, 480, 35, 50, 'patrol', 0),
(52, 64, 'Vexis, The Mirror Jester', 2900, 175, 78, 950, 1650, 35, 100, 'boss', 1),

-- W12: Abyssal Neon Reef (53..58)
(53, 65, 'Neon Angler', 1400, 134, 58, 440, 550, 36, 45, 'ranged', 0),
(54, 66, 'Coral Leviathan', 1650, 144, 68, 490, 610, 36, 48, 'guardian', 0),
(55, 67, 'Biolume Siren', 1480, 148, 60, 470, 590, 36, 46, 'ranged', 0),
(56, 68, 'Trench Stalker', 1760, 158, 66, 530, 660, 36, 50, 'stalker', 0),
(57, 66, 'Abyssal Jelly', 1320, 138, 55, 430, 540, 36, 42, 'patrol', 0),
(58, 69, 'Charybdis, The Lantern Kraken', 4200, 215, 96, 1300, 2400, 36, 100, 'boss', 1),

-- W13: Iron Skyforge (59..64)
(59, 70, 'Storm Valet', 1950, 170, 74, 580, 740, 37, 45, 'patrol', 0),
(60, 71, 'Thunder Knight', 2250, 182, 84, 640, 820, 37, 48, 'guardian', 0),
(61, 72, 'Dynamo Archon', 2100, 192, 78, 660, 860, 37, 50, 'ranged', 0),
(62, 73, 'Skyforge Dragoon', 2400, 200, 88, 700, 920, 37, 52, 'stalker', 0),
(63, 71, 'Gilded Valkyrie', 2280, 195, 82, 680, 890, 37, 48, 'stalker', 0),
(64, 74, 'Valkyrion, The Storm Seraph', 5800, 260, 118, 1750, 3400, 37, 100, 'boss', 1),

-- W14: Porcelain Gardens (65..70)
(65, 76, 'Cracked Figurine', 2650, 215, 94, 760, 1050, 38, 48, 'patrol', 0),
(66, 77, 'Silk Puppeteer', 2850, 228, 98, 820, 1150, 38, 50, 'ranged', 0),
(67, 78, 'Musicbox Automaton', 3200, 236, 112, 880, 1250, 38, 52, 'guardian', 0),
(68, 77, 'Porcelain Duelist', 2980, 240, 102, 860, 1200, 38, 52, 'stalker', 0),
(69, 78, 'Ivory Widow', 3100, 246, 108, 900, 1300, 38, 55, 'stalker', 0),
(70, 79, 'Mademoiselle Vitra, The Porcelain Empress', 7800, 310, 142, 2300, 4800, 38, 100, 'boss', 1),

-- W15: Sanctuary of Nowhere (71..72)
(71, 81, 'Rainborn Shade', 3600, 270, 122, 1050, 1550, 39, 55, 'stalker', 0),
(72, 84, 'Hirono, The Little Nowhere King', 12500, 375, 175, 4500, 12000, 39, 100, 'boss', 1)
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

-- ============================================================
-- 4. 6 NEW STAGE 2 REGIONAL QUESTS (IDs 10..15)
-- ============================================================
INSERT INTO quests (id, title, description, target_monster_id, target_count, xp_reward, gold_reward, reward_item_id) VALUES
(10, 'Sentinel of the Eclipse', 'Defeat the Eclipse Sentinel guarding Eclipse Gatehouse to claim your foothold in Stage 2.', 46, 1, 900, 1800, 35),
(11, 'Shatter the Mirror Act', 'Silence Vexis, The Mirror Jester inside the Jester''s Stage.', 52, 1, 1400, 2800, 40),
(12, 'Lights of the Abyss', 'Vanquish Charybdis, The Lantern Kraken inside Kraken''s Maw.', 58, 1, 1900, 4200, 36),
(13, 'Breaker of the Storm', 'Overcome Valkyrion, The Storm Seraph atop the Aerie of Six Wings.', 64, 1, 2500, 5800, 37),
(14, 'Crown of Cracked Ivory', 'Defeat Mademoiselle Vitra, The Porcelain Empress inside her parlor.', 70, 1, 3200, 8200, 42),
(15, 'The Little Nowhere King', 'Confront Hirono, The Little Nowhere King upon The Paper Throne to complete Stage 2!', 72, 1, 6000, 15000, 39)
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    description = VALUES(description),
    target_monster_id = VALUES(target_monster_id),
    target_count = VALUES(target_count),
    xp_reward = VALUES(xp_reward),
    gold_reward = VALUES(gold_reward),
    reward_item_id = VALUES(reward_item_id);

COMMIT;
