<?php

declare(strict_types=1);

require_once __DIR__ . '/world_catalog.php';
require_once __DIR__ . '/evolution_catalog.php';

/**
 * Shared database queries, equipment upgrade/rarity/enchant math, class/talent aggregation,
 * companion unlocks, bestiary mastery, achievements, and state formatters.
 */

function gameEquipmentTypes(): array
{
    return ['weapon', 'shield', 'armor', 'relic'];
}

function gameIsEquipmentType(string $type): bool
{
    return in_array($type, gameEquipmentTypes(), true);
}

/**
 * Computes effective stats for an item given upgrade level (+0..+15) and rarity multiplier.
 */
function gameItemEffectiveStats(array $item, int $upgradeLevel = 0, string $rarity = 'common'): array
{
    $level = max(0, min(15, $upgradeLevel));
    $tier = max(1, (int) ($item['tier'] ?? 1));
    $type = (string) ($item['type'] ?? '');

    $attack = (int) ($item['attack_bonus'] ?? 0);
    $defence = (int) ($item['defence_bonus'] ?? 0);
    $hp = (int) ($item['hp_bonus'] ?? 0);

    if ($level > 0 && gameIsEquipmentType($type)) {
        // Extra transcendent scaling per rank beyond +10
        $transcendentRanks = max(0, $level - 10);
        if ($type === 'weapon') {
            $attack += $level * (2 + $tier) + ($transcendentRanks * (4 + $tier));
            if ($defence > 0) {
                $defence += (int) floor($level * 0.75) + $transcendentRanks;
            }
        } elseif ($type === 'shield') {
            $defence += $level * (2 + $tier) + ($transcendentRanks * (3 + $tier));
            $hp += $level * (4 * $tier) + ($transcendentRanks * 10 * $tier);
        } elseif ($type === 'armor') {
            $defence += $level * (1 + $tier) + ($transcendentRanks * (2 + $tier));
            $hp += $level * (8 + 4 * $tier) + ($transcendentRanks * (20 + 8 * $tier));
        } elseif ($type === 'relic') {
            $attack += $level * (1 + $tier) + ($transcendentRanks * (2 + $tier));
            $defence += $level * (1 + (int) floor($tier / 2)) + ($transcendentRanks * (1 + $tier));
            $hp += $level * (5 * $tier) + ($transcendentRanks * 12 * $tier);
        }
    }

    $rarities = evolutionRarityMultipliers();
    $mult = (float) ($rarities[$rarity]['mult'] ?? 1.0);
    if ($mult > 1.0 && gameIsEquipmentType($type)) {
        $attack = $attack > 0 ? (int) ceil($attack * $mult) : 0;
        $defence = $defence > 0 ? (int) ceil($defence * $mult) : 0;
        $hp = $hp > 0 ? (int) ceil($hp * $mult) : 0;
    }

    return [
        'attackBonus' => $attack,
        'defenceBonus' => $defence,
        'hpBonus' => $hp,
    ];
}

function gameItemUpgradeCost(array $item, int $currentLevel, int $masterSmithRank = 0): array
{
    $nextLevel = $currentLevel + 1;
    $tier = max(1, (int) ($item['tier'] ?? 1));
    $basePrice = max(20, (int) ($item['price'] ?? 25));

    $discount = max(0.5, 1.0 - ($masterSmithRank * 0.10));
    $transcendentMult = $nextLevel >= 11 ? (1.35 + ($nextLevel - 11) * 0.18) : 1.0;
    $goldCost = max(10, (int) round((($basePrice * 0.55 + $tier * 18) * $nextLevel * $transcendentMult) * $discount));
    $materialId = null;
    if ($nextLevel >= 11) {
        $materialId = !empty($item['upgrade_material_id']) ? (int) $item['upgrade_material_id'] : 35;
    } elseif ($nextLevel >= 4 && !empty($item['upgrade_material_id'])) {
        $materialId = (int) $item['upgrade_material_id'];
    }
    $materialQty = $materialId !== null ? max(1, (int) ceil(($nextLevel - 2) / 2)) : 0;

    return [
        'nextLevel' => $nextLevel,
        'goldCost' => $goldCost,
        'materialId' => $materialId,
        'materialQty' => $materialQty,
    ];
}

/**
 * Checks whether all 10 Stage 1 Bosses have been defeated to unlock Stage 2: Eclipse Gate.
 */
function gameStage2SealStatus(array $allMonsters, array $mapsById, array $defeatedIds): array
{
    $bossIds = worldStage1BossIds();
    $sealColors = [
        2  => '#8be067',
        16 => '#59b86c',
        3  => '#9e8cff',
        6  => '#c78cff',
        22 => '#7ce0ff',
        26 => '#ffd05c',
        30 => '#6ee88e',
        34 => '#f5b858',
        9  => '#ff7847',
        40 => '#d4aaff',
    ];
    $monstersById = [];
    foreach ($allMonsters as $m) {
        $monstersById[(int) $m['id']] = $m;
    }

    $seals = [];
    $broken = 0;
    foreach ($bossIds as $bid) {
        $m = $monstersById[$bid] ?? null;
        if (!$m) continue;
        $map = $mapsById[(int) ($m['mapId'] ?? 1)] ?? null;
        $defeated = in_array($bid, $defeatedIds, true);
        if ($defeated) $broken++;
        $seals[] = [
            'monsterId' => $bid,
            'name' => $m['name'],
            'mapName' => $map['name'] ?? 'Stage 1',
            'region' => $map['region'] ?? 'Stage 1',
            'defeated' => $defeated,
            'color' => $sealColors[$bid] ?? '#e5cf82',
        ];
    }

    $required = count($seals);
    return [
        'requiredCount' => $required,
        'brokenCount' => $broken,
        'unlocked' => $required > 0 && $broken >= $required,
        'seals' => $seals,
    ];
}

function gameMapIdByName(PDO $pdo, string $mapName): ?int
{
    $statement = $pdo->prepare('SELECT id FROM maps WHERE name = :map_name LIMIT 1');
    $statement->execute(['map_name' => $mapName]);
    $mapId = $statement->fetchColumn();

    return $mapId === false ? null : (int) $mapId;
}

function gameLoadAllMaps(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT id, name, description, width, height, spawn_x, spawn_y,
                region, biome, recommended_level, difficulty, has_waystone
         FROM maps
         ORDER BY id'
    )->fetchAll();

    $mapsById = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $mapsById[$id] = [
            'id' => $id,
            'name' => $row['name'],
            'description' => $row['description'] ?? '',
            'width' => (int) $row['width'],
            'height' => (int) $row['height'],
            'spawnX' => (int) $row['spawn_x'],
            'spawnY' => (int) $row['spawn_y'],
            'region' => $row['region'] ?? 'Emerald Heartland',
            'biome' => $row['biome'] ?? 'meadow',
            'level' => (int) ($row['recommended_level'] ?? 1),
            'difficulty' => $row['difficulty'] ?? 'Normal',
            'hasWaystone' => (bool) ($row['has_waystone'] ?? false),
        ];
    }

    return $mapsById;
}

function gameLoadAllMonsters(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT id, map_id, name, hp, attack, defence, xp_reward, gold_reward,
                drop_item_id, drop_chance, ai_type, is_boss
         FROM monsters
         ORDER BY id'
    )->fetchAll();

    return array_map(
        static fn(array $m): array => [
            'id' => (int) $m['id'],
            'map_id' => $m['map_id'] === null ? null : (int) $m['map_id'],
            'mapId' => $m['map_id'] === null ? null : (int) $m['map_id'],
            'name' => $m['name'],
            'hp' => (int) $m['hp'],
            'attack' => (int) $m['attack'],
            'defence' => (int) $m['defence'],
            'xpReward' => (int) $m['xp_reward'],
            'xp_reward' => (int) $m['xp_reward'],
            'goldReward' => (int) $m['gold_reward'],
            'gold_reward' => (int) $m['gold_reward'],
            'dropItemId' => $m['drop_item_id'] === null ? null : (int) $m['drop_item_id'],
            'drop_item_id' => $m['drop_item_id'] === null ? null : (int) $m['drop_item_id'],
            'dropChance' => (int) $m['drop_chance'],
            'drop_chance' => (int) $m['drop_chance'],
            'aiType' => $m['ai_type'] ?? 'patrol',
            'ai_type' => $m['ai_type'] ?? 'patrol',
            'isBoss' => (bool) ($m['is_boss'] ?? false),
            'is_boss' => (int) ($m['is_boss'] ?? 0),
        ],
        $rows
    );
}

function gameLoadCharacterTalents(PDO $pdo, int $characterId): array
{
    $stmt = $pdo->prepare(
        'SELECT talent_key, rank FROM character_talents WHERE character_id = :cid'
    );
    $stmt->execute(['cid' => $characterId]);
    $ranks = [];
    foreach ($stmt->fetchAll() as $row) {
        $ranks[(string) $row['talent_key']] = (int) $row['rank'];
    }

    return $ranks;
}

function gameLoadPlayer(PDO $pdo, int $userId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT c.id, c.id AS character_id, c.name, c.level, c.hp,
                   c.max_hp AS base_max_hp,
                   c.mp, c.max_mp AS base_max_mp,
                   c.hero_class, c.active_companion, c.active_title, c.highest_rift_floor,
                   c.xp, c.xp_to_next_level, c.gold,
                   c.attack AS base_attack, c.defence AS base_defence,
                   p.current_map_id, p.pos_x, p.pos_y,
                   p.dark_ruins_unlocked, p.ashen_citadel_unlocked,
                   m.name AS map_name, m.width AS map_width, m.height AS map_height,
                   m.region AS map_region, m.biome AS map_biome,
                   m.recommended_level AS map_level, m.difficulty AS map_difficulty
            FROM characters c
            INNER JOIN player_progress p ON p.character_id = c.id
            INNER JOIN maps m ON m.id = p.current_map_id
            WHERE c.user_id = :user_id
            LIMIT 1';

    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute(['user_id' => $userId]);
    $player = $statement->fetch();

    if (!$player) {
        return null;
    }

    $characterId = (int) $player['id'];
    $classes = evolutionClasses();
    $classKey = isset($classes[$player['hero_class']]) ? (string) $player['hero_class'] : 'knight';
    $classDef = $classes[$classKey];
    $talents = gameLoadCharacterTalents($pdo, $characterId);

    // Equipped Gear + Rarities + Affixes + Enchantments
    $equipStmt = $pdo->prepare(
        'SELECT i.id, i.name, i.type, i.tier, i.attack_bonus, i.defence_bonus, i.hp_bonus,
                inv.upgrade_level, inv.rarity, inv.enchant_element, inv.affix_key
         FROM inventory inv
         INNER JOIN items i ON i.id = inv.item_id
         WHERE inv.character_id = :character_id AND inv.is_equipped = 1 AND inv.quantity > 0'
    );
    $equipStmt->execute(['character_id' => $characterId]);

    $bonusAtk = (int) $classDef['bonusAttack'] + (($talents['fierce_strikes'] ?? 0) * 4);
    $bonusDef = (int) $classDef['bonusDefence'] + (($talents['bulwark_poise'] ?? 0) * 3);
    $bonusHp = (($talents['titan_vitality'] ?? 0) * 26);
    $bonusMp = (($talents['arcane_well'] ?? 0) * 18);
    $critChance = 5 + (int) $classDef['bonusCrit'] + (($talents['keen_edge'] ?? 0) * 5);
    $lifestealPct = 0;
    $thornsPct = 0;
    $goldBonusPct = (($talents['golden_touch'] ?? 0) * 12);
    $xpBonusPct = (($talents['apex_hunter'] ?? 0) * 12);
    $dropBonusPct = (($talents['apex_hunter'] ?? 0) * 8);

    $weaponVisual = null;
    $shieldVisual = null;
    $weaponElement = 'none';

    foreach ($equipStmt->fetchAll() as $eq) {
        $rarity = (string) ($eq['rarity'] ?? 'common');
        $eff = gameItemEffectiveStats($eq, (int) ($eq['upgrade_level'] ?? 0), $rarity);
        $bonusAtk += $eff['attackBonus'];
        $bonusDef += $eff['defenceBonus'];
        $bonusHp += $eff['hpBonus'];

        $affix = (string) ($eq['affix_key'] ?? '');
        if ($affix === 'keen') $critChance += 8;
        elseif ($affix === 'vampiric') $lifestealPct += 8;
        elseif ($affix === 'gilded') $goldBonusPct += 15;
        elseif ($affix === 'thorns') $thornsPct += 18;
        elseif ($affix === 'arcane') $bonusMp += 20;

        if ($eq['type'] === 'weapon') {
            $weaponElement = (string) ($eq['enchant_element'] ?? 'none');
            $weaponVisual = [
                'tier' => (int) ($eq['tier'] ?? 1),
                'element' => $weaponElement,
                'rarity' => $rarity,
            ];
        } elseif ($eq['type'] === 'shield') {
            $shieldVisual = [
                'tier' => (int) ($eq['tier'] ?? 1),
                'rarity' => $rarity,
            ];
        }
    }

    // Active Companion passive bonuses
    $activeCompanion = (string) ($player['active_companion'] ?: 'wisp');
    if ($activeCompanion === 'wolf') {
        $critChance += 8;
    } elseif ($activeCompanion === 'owl') {
        $goldBonusPct += 22;
        $dropBonusPct += 15;
    } elseif ($activeCompanion === 'drake') {
        $bonusAtk += 6;
    } elseif ($activeCompanion === 'hirono') {
        $goldBonusPct += 20;
    }

    $scaledBaseHp = (int) round((int) $player['base_max_hp'] * (float) $classDef['hpMultiplier']);
    $scaledBaseMp = (int) round(max(50, 45 + ((int) $player['level'] * 10)) * (float) $classDef['mpMultiplier']);

    $spentPoints = array_sum($talents);
    $totalPoints = max(0, (int) $player['level'] - 1);

    $player['hero_class'] = $classKey;
    $player['class_name'] = $classDef['name'];
    $rawTotalAtk = (int) $player['base_attack'] + $bonusAtk;
    $rawTotalDef = (int) $player['base_defence'] + $bonusDef;
    if ($activeCompanion === 'hirono') {
        $rawTotalAtk = (int) round($rawTotalAtk * 1.15);
        $rawTotalDef = (int) round($rawTotalDef * 1.15);
    }
    $player['attack'] = $rawTotalAtk;
    $player['defence'] = $rawTotalDef;
    $player['max_hp'] = max(1, $scaledBaseHp + $bonusHp);
    $player['hp'] = min((int) $player['max_hp'], max(0, (int) $player['hp']));
    $player['max_mp'] = max(20, $scaledBaseMp + $bonusMp);
    $player['mp'] = min((int) $player['max_mp'], max(0, (int) $player['mp']));
    $player['crit_chance'] = min(75, $critChance);
    $player['lifesteal_pct'] = min(50, $lifestealPct);
    $player['thorns_pct'] = min(50, $thornsPct);
    $player['gold_bonus_pct'] = $goldBonusPct;
    $player['xp_bonus_pct'] = $xpBonusPct;
    $player['drop_bonus_pct'] = $dropBonusPct;
    $player['weapon_element'] = $weaponElement;
    $player['weapon_visual'] = $weaponVisual;
    $player['shield_visual'] = $shieldVisual;
    $player['talents'] = $talents;
    $player['talent_points_available'] = max(0, $totalPoints - $spentPoints);
    $player['speed_multiplier'] = (float) $classDef['speedMultiplier'];

    return $player;
}

function gameSyncCompanions(PDO $pdo, array $player, array $discoveries, array $solvedPuzzles, array $defeatedIds): array
{
    $cid = (int) $player['id'];
    $level = (int) $player['level'];
    $unlocks = ['wisp'];

    $frostMaps = [21, 22, 23, 24, 25, 26, 27];
    if ($level >= 6 || array_intersect($frostMaps, $discoveries)) {
        $unlocks[] = 'wolf';
    }
    if ($level >= 9 || count($solvedPuzzles) >= 2) {
        $unlocks[] = 'owl';
    }
    $bossIds = worldStage1BossIds();
    if ($level >= 12 || count(array_intersect($bossIds, $defeatedIds)) >= 2) {
        $unlocks[] = 'drake';
    }
    if (in_array(72, $defeatedIds, true)) {
        $unlocks[] = 'hirono';
    }

    $ins = $pdo->prepare(
        'INSERT IGNORE INTO character_companions (character_id, companion_key) VALUES (:cid, :ckey)'
    );
    foreach ($unlocks as $ckey) {
        $ins->execute(['cid' => $cid, 'ckey' => $ckey]);
    }

    $stmt = $pdo->prepare('SELECT companion_key FROM character_companions WHERE character_id = :cid');
    $stmt->execute(['cid' => $cid]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function gameLoadBestiary(PDO $pdo, int $characterId, array $allMonsters, array $mapsById): array
{
    $stmt = $pdo->prepare(
        'SELECT monster_id, COUNT(*) AS kills
         FROM battle_logs
         WHERE character_id = :cid AND result = "victory"
         GROUP BY monster_id'
    );
    $stmt->execute(['cid' => $characterId]);
    $killsById = [];
    foreach ($stmt->fetchAll() as $row) {
        $killsById[(int) $row['monster_id']] = (int) $row['kills'];
    }

    return array_map(
        static function (array $m) use ($killsById, $mapsById): array {
            $id = (int) $m['id'];
            $kills = $killsById[$id] ?? 0;
            $mapId = (int) ($m['mapId'] ?? 2);
            $map = $mapsById[$mapId] ?? null;
            $biome = $map['biome'] ?? 'forest';
            return [
                'id' => $id,
                'name' => $m['name'],
                'mapName' => $map['name'] ?? 'Frontier',
                'biome' => $biome,
                'weakness' => evolutionBiomeWeakness($biome),
                'hp' => (int) $m['hp'],
                'attack' => (int) $m['attack'],
                'defence' => (int) $m['defence'],
                'aiType' => $m['aiType'],
                'isBoss' => (bool) $m['isBoss'],
                'kills' => $kills,
                'mastered' => $kills >= ($m['isBoss'] ? 1 : 3),
            ];
        },
        $allMonsters
    );
}

function gameSyncAchievements(
    PDO $pdo,
    array $player,
    array $discoveries,
    array $solvedPuzzles,
    array $defeatedIds,
    array $inventory
): array {
    $cid = (int) $player['id'];
    $level = (int) $player['level'];
    $rift = (int) ($player['highest_rift_floor'] ?? 0);

    $maxForge = 0;
    $hasLegendary = false;
    foreach ($inventory as $item) {
        $maxForge = max($maxForge, (int) ($item['upgradeLevel'] ?? 0));
        if (($item['rarity'] ?? '') === 'legendary') {
            $hasLegendary = true;
        }
    }

    $bossIds = worldStage1BossIds();
    $bossKills = count(array_intersect($bossIds, $defeatedIds));
    $stage2Unlocked = ($bossKills >= count($bossIds));

    $earned = [];
    if (count($defeatedIds) >= 1) $earned[] = 'first_victory';
    if ($level >= 5) $earned[] = 'level_5';
    if ($level >= 15) $earned[] = 'level_15';
    if ($level >= 25) $earned[] = 'level_25';
    if (count($discoveries) >= 15) $earned[] = 'explorer_15';
    if (count($discoveries) >= 54) $earned[] = 'explorer_54';
    if (count($discoveries) >= 84) $earned[] = 'explorer_84';
    if (count($solvedPuzzles) >= 3) $earned[] = 'puzzle_3';
    if (count($solvedPuzzles) >= 10) $earned[] = 'puzzle_10';
    if ($maxForge >= 5) $earned[] = 'forge_5';
    if ($maxForge >= 10) $earned[] = 'forge_10';
    if ($maxForge >= 15) $earned[] = 'forge_15';
    if ($hasLegendary) $earned[] = 'legendary_gear';
    if ($bossKills >= 3) $earned[] = 'boss_slayer_3';
    if (in_array(9, $defeatedIds, true)) $earned[] = 'regent_slayer';
    if (in_array(40, $defeatedIds, true)) $earned[] = 'archon_slayer';
    if ($stage2Unlocked) $earned[] = 'stage2_unlocked';
    if (in_array(52, $defeatedIds, true) && in_array(58, $defeatedIds, true)) $earned[] = 'jester_kraken_slayer';
    if (in_array(70, $defeatedIds, true)) $earned[] = 'porcelain_slayer';
    if (in_array(72, $defeatedIds, true)) $earned[] = 'nowhere_sovereign';
    if ($rift >= 5) $earned[] = 'rift_5';
    if ($rift >= 15) $earned[] = 'rift_15';

    if ($earned) {
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO character_achievements (character_id, achievement_key) VALUES (:cid, :akey)'
        );
        foreach ($earned as $akey) {
            $ins->execute(['cid' => $cid, 'akey' => $akey]);
        }
    }

    $stmt = $pdo->prepare('SELECT achievement_key FROM character_achievements WHERE character_id = :cid');
    $stmt->execute(['cid' => $cid]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function gameRecordDiscovery(PDO $pdo, int $characterId, int $mapId): void
{
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO player_discoveries (character_id, map_id)
         VALUES (:character_id, :map_id)'
    );
    $stmt->execute([
        'character_id' => $characterId,
        'map_id' => $mapId,
    ]);
}

function gameLoadDiscoveries(PDO $pdo, int $characterId): array
{
    $stmt = $pdo->prepare(
        'SELECT map_id FROM player_discoveries WHERE character_id = :character_id ORDER BY map_id'
    );
    $stmt->execute(['character_id' => $characterId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function gameLoadSolvedPuzzles(PDO $pdo, int $characterId): array
{
    $stmt = $pdo->prepare(
        'SELECT puzzle_key FROM player_puzzles WHERE character_id = :character_id'
    );
    $stmt->execute(['character_id' => $characterId]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function gameLoadOpenedTreasures(PDO $pdo, int $characterId): array
{
    $stmt = $pdo->prepare(
        'SELECT treasure_key FROM player_treasures WHERE character_id = :character_id'
    );
    $stmt->execute(['character_id' => $characterId]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function gameLoadDefeatedMonsterIds(PDO $pdo, int $characterId): array
{
    $stmt = $pdo->prepare(
        'SELECT DISTINCT monster_id FROM battle_logs
         WHERE character_id = :character_id AND result = :result'
    );
    $stmt->execute([
        'character_id' => $characterId,
        'result' => 'victory',
    ]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function gameLoadQuestChain(PDO $pdo, int $characterId, bool $forUpdate = false): array
{
    $quests = $pdo->query(
        'SELECT q.id, q.title, q.description, q.target_monster_id, q.target_count,
                q.xp_reward, q.gold_reward, q.reward_item_id,
                m.name AS monster_name, m.map_id AS monster_map_id,
                mp.name AS map_name, i.name AS reward_item_name
         FROM quests q
         LEFT JOIN monsters m ON m.id = q.target_monster_id
         LEFT JOIN maps mp ON mp.id = m.map_id
         LEFT JOIN items i ON i.id = q.reward_item_id
         ORDER BY q.id'
    )->fetchAll();

    $sql = 'SELECT id, quest_id, progress, status
            FROM player_quests
            WHERE character_id = :character_id
            ORDER BY id';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }
    $pqStmt = $pdo->prepare($sql);
    $pqStmt->execute(['character_id' => $characterId]);
    $byQuestId = [];
    foreach ($pqStmt->fetchAll() as $row) {
        $byQuestId[(int) $row['quest_id']] = $row;
    }

    $defeatedIds = gameLoadDefeatedMonsterIds($pdo, $characterId);
    $previousCompleted = true;
    $chain = [];

    foreach ($quests as $quest) {
        $qId = (int) $quest['id'];
        $targetMonsterId = (int) ($quest['target_monster_id'] ?? 0);
        $targetCount = max(1, (int) $quest['target_count']);
        $pq = $byQuestId[$qId] ?? null;

        if (!$pq && $previousCompleted) {
            $alreadyBeatBoss = $qId > 1 && $targetCount === 1 && in_array($targetMonsterId, $defeatedIds, true);
            $initProgress = $alreadyBeatBoss ? 1 : 0;
            $initStatus = $alreadyBeatBoss ? 'completed' : 'active';

            $ins = $pdo->prepare(
                'INSERT INTO player_quests (character_id, quest_id, progress, status)
                 VALUES (:character_id, :quest_id, :progress, :status)'
            );
            $ins->execute([
                'character_id' => $characterId,
                'quest_id' => $qId,
                'progress' => $initProgress,
                'status' => $initStatus,
            ]);
            if ($alreadyBeatBoss && !empty($quest['reward_item_id'])) {
                gameGrantInventoryItem($pdo, $characterId, (int) $quest['reward_item_id'], 1);
            }
            $pq = [
                'id' => (int) $pdo->lastInsertId(),
                'quest_id' => $qId,
                'progress' => $initProgress,
                'status' => $initStatus,
            ];
        }

        $status = $pq ? (string) $pq['status'] : 'locked';
        $progress = $pq ? min($targetCount, (int) $pq['progress']) : 0;
        $isDone = in_array($status, ['completed', 'claimed'], true) || $progress >= $targetCount;

        $chain[] = [
            'id' => $qId,
            'playerQuestId' => $pq ? (int) $pq['id'] : null,
            'title' => $quest['title'],
            'description' => $quest['description'] ?? '',
            'targetMonsterId' => $targetMonsterId,
            'monsterName' => $quest['monster_name'] ?? 'Monster',
            'mapName' => $quest['map_name'] ?? 'Unknown Realm',
            'progress' => $progress,
            'targetCount' => $targetCount,
            'status' => $status,
            'xpReward' => (int) $quest['xp_reward'],
            'goldReward' => (int) $quest['gold_reward'],
            'rewardItemId' => $quest['reward_item_id'] === null ? null : (int) $quest['reward_item_id'],
            'rewardItemName' => $quest['reward_item_name'] ?? null,
        ];

        $previousCompleted = $isDone;
    }

    return $chain;
}

function gameActiveHeadlineQuest(array $questChain): array
{
    foreach ($questChain as $q) {
        if ($q['status'] === 'active') {
            return $q;
        }
    }
    return end($questChain) ?: [
        'id' => 1,
        'title' => 'Pembersihan Hutan',
        'progress' => 0,
        'targetCount' => 3,
        'status' => 'active',
    ];
}

function gameLoadPotions(PDO $pdo, int $characterId, bool $forUpdate = false): array
{
    $sql = 'SELECT inv.id, inv.item_id, inv.quantity, i.name, i.hp_restore, i.mp_restore, i.buff_type
            FROM inventory inv
            INNER JOIN items i ON i.id = inv.item_id
            WHERE inv.character_id = :character_id AND i.type = :potion_type AND inv.quantity > 0
            ORDER BY i.id ASC';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'character_id' => $characterId,
        'potion_type' => 'potion',
    ]);
    $rows = $statement->fetchAll();
    $quantity = array_sum(array_map(
        static fn(array $row): int => max(0, (int) $row['quantity']),
        $rows
    ));

    return [
        'item_id' => isset($rows[0]) ? (int) $rows[0]['item_id'] : 1,
        'quantity' => $quantity,
        'rows' => $rows,
    ];
}

function gameLoadInventory(PDO $pdo, int $characterId): array
{
    $itemNamesById = [];
    foreach ($pdo->query('SELECT id, name FROM items')->fetchAll() as $row) {
        $itemNamesById[(int) $row['id']] = $row['name'];
    }

    $talents = gameLoadCharacterTalents($pdo, $characterId);
    $masterSmithRank = (int) ($talents['master_smith'] ?? 0);
    $affixDefs = evolutionAffixes();

    $statement = $pdo->prepare(
        'SELECT i.id, i.name, i.type, i.description, i.hp_restore, i.mp_restore, i.buff_type,
                i.attack_bonus, i.defence_bonus, i.hp_bonus, i.price,
                i.tier, i.upgrade_material_id,
                SUM(inv.quantity) AS quantity,
                MAX(inv.is_equipped) AS is_equipped,
                MAX(inv.upgrade_level) AS upgrade_level,
                MAX(inv.rarity) AS rarity,
                MAX(inv.enchant_element) AS enchant_element,
                MAX(inv.affix_key) AS affix_key
         FROM inventory inv
         INNER JOIN items i ON i.id = inv.item_id
         WHERE inv.character_id = :character_id
         GROUP BY i.id, i.name, i.type, i.description, i.hp_restore, i.mp_restore, i.buff_type,
                  i.attack_bonus, i.defence_bonus, i.hp_bonus, i.price,
                  i.tier, i.upgrade_material_id
         HAVING SUM(inv.quantity) > 0
         ORDER BY FIELD(i.type, "weapon", "shield", "armor", "relic", "potion", "material", "quest_item"), i.tier ASC, i.id ASC'
    );
    $statement->execute(['character_id' => $characterId]);
    $rawRows = $statement->fetchAll();

    $ownedQtyById = [];
    foreach ($rawRows as $r) {
        $ownedQtyById[(int) $r['id']] = (int) $r['quantity'];
    }

    return array_map(
        static function (array $item) use ($itemNamesById, $ownedQtyById, $masterSmithRank, $affixDefs): array {
            $upgradeLevel = (int) ($item['upgrade_level'] ?? 0);
            $rarity = (string) ($item['rarity'] ?? 'common');
            $enchant = (string) ($item['enchant_element'] ?? 'none');
            $affixKey = $item['affix_key'] ? (string) $item['affix_key'] : null;
            $affixInfo = ($affixKey && isset($affixDefs[$affixKey])) ? $affixDefs[$affixKey] : null;

            $isEquip = gameIsEquipmentType($item['type']);
            $eff = gameItemEffectiveStats($item, $upgradeLevel, $rarity);
            $upgrade = null;

            if ($isEquip && $upgradeLevel < 15) {
                $cost = gameItemUpgradeCost($item, $upgradeLevel, $masterSmithRank);
                $nextEff = gameItemEffectiveStats($item, $upgradeLevel + 1, $rarity);
                $matId = $cost['materialId'];
                $upgrade = [
                    'nextLevel' => $cost['nextLevel'],
                    'goldCost' => $cost['goldCost'],
                    'materialId' => $matId,
                    'materialName' => $matId ? ($itemNamesById[$matId] ?? 'Material') : null,
                    'materialQty' => $cost['materialQty'],
                    'ownedMaterialQty' => $matId ? ($ownedQtyById[$matId] ?? 0) : 0,
                    'nextAttackBonus' => $nextEff['attackBonus'],
                    'nextDefenceBonus' => $nextEff['defenceBonus'],
                    'nextHpBonus' => $nextEff['hpBonus'],
                ];
            }

            $displayName = $item['name'];
            if ($affixInfo) {
                $displayName .= ' ' . $affixInfo['label'];
            }
            if ($upgradeLevel > 0) {
                $displayName .= ' +' . $upgradeLevel;
            }

            return [
                'id' => (int) $item['id'],
                'name' => $item['name'],
                'displayName' => $displayName,
                'type' => $item['type'],
                'tier' => (int) ($item['tier'] ?? 1),
                'rarity' => $rarity,
                'enchantElement' => $enchant,
                'affixKey' => $affixKey,
                'affixDesc' => $affixInfo ? $affixInfo['desc'] : null,
                'description' => $item['description'],
                'hpRestore' => (int) $item['hp_restore'],
                'mpRestore' => (int) ($item['mp_restore'] ?? 0),
                'buffType' => $item['buff_type'] ?? null,
                'attackBonus' => $eff['attackBonus'],
                'defenceBonus' => $eff['defenceBonus'],
                'hpBonus' => $eff['hpBonus'],
                'price' => (int) $item['price'],
                'quantity' => $isEquip ? 1 : (int) $item['quantity'],
                'isEquipped' => (bool) $item['is_equipped'],
                'upgradeLevel' => $upgradeLevel,
                'maxUpgradeLevel' => 15,
                'upgrade' => $upgrade,
            ];
        },
        $rawRows
    );
}

function gameLoadShopItems(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT id, name, type, description, hp_restore, mp_restore, buff_type,
                attack_bonus, defence_bonus, hp_bonus, price, tier
         FROM items
         WHERE price > 0 AND type IN ("potion", "weapon", "shield", "armor", "relic")
         ORDER BY FIELD(type, "potion", "weapon", "shield", "armor", "relic"), tier ASC, price ASC'
    );

    return array_map(
        static fn(array $item): array => [
            'id' => (int) $item['id'],
            'name' => $item['name'],
            'type' => $item['type'],
            'tier' => (int) ($item['tier'] ?? 1),
            'description' => $item['description'],
            'hpRestore' => (int) $item['hp_restore'],
            'mpRestore' => (int) ($item['mp_restore'] ?? 0),
            'buffType' => $item['buff_type'] ?? null,
            'attackBonus' => (int) $item['attack_bonus'],
            'defenceBonus' => (int) $item['defence_bonus'],
            'hpBonus' => (int) $item['hp_bonus'],
            'price' => (int) $item['price'],
            'uniqueEquipment' => gameIsEquipmentType($item['type']),
        ],
        $statement->fetchAll()
    );
}

function gameGrantInventoryItem(PDO $pdo, int $characterId, int $itemId, int $amount = 1): void
{
    if ($amount <= 0) {
        return;
    }

    $typeStmt = $pdo->prepare('SELECT type FROM items WHERE id = :id LIMIT 1');
    $typeStmt->execute(['id' => $itemId]);
    $itemType = (string) ($typeStmt->fetchColumn() ?: '');
    $isEquip = gameIsEquipmentType($itemType);

    $ownedStatement = $pdo->prepare(
        'SELECT id, quantity, upgrade_level
         FROM inventory
         WHERE character_id = :character_id AND item_id = :item_id
         ORDER BY id
         LIMIT 1
         FOR UPDATE'
    );
    $ownedStatement->execute([
        'character_id' => $characterId,
        'item_id' => $itemId,
    ]);
    $ownedRow = $ownedStatement->fetch();

    if ($ownedRow) {
        if ($isEquip && (int) $ownedRow['quantity'] >= 1) {
            $newUpgrade = min(15, (int) $ownedRow['upgrade_level'] + 1);
            $upd = $pdo->prepare('UPDATE inventory SET quantity = 1, upgrade_level = :lvl WHERE id = :id');
            $upd->execute(['lvl' => $newUpgrade, 'id' => $ownedRow['id']]);
            return;
        }
        $update = $pdo->prepare(
            'UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id'
        );
        $update->execute([
            'quantity' => $isEquip ? 1 : ((int) $ownedRow['quantity'] + $amount),
            'inventory_id' => $ownedRow['id'],
        ]);
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO inventory (character_id, item_id, quantity, is_equipped, upgrade_level)
         VALUES (:character_id, :item_id, :quantity, 0, 0)'
    );
    $insert->execute([
        'character_id' => $characterId,
        'item_id' => $itemId,
        'quantity' => $isEquip ? 1 : $amount,
    ]);
}

function gameAwardXpAndGold(PDO $pdo, array $player, int $earnedXp, int $earnedGold): array
{
    $updatedXp = (int) $player['xp'] + max(0, $earnedXp);
    $updatedLevel = (int) $player['level'];
    $levelsGained = 0;

    while ($updatedXp >= $updatedLevel * 100) {
        $updatedLevel++;
        $levelsGained++;
    }

    $leveledUp = $levelsGained > 0;
    $baseMaxHp = (int) ($player['base_max_hp'] ?? $player['max_hp']);
    $updatedBaseMaxHp = $baseMaxHp + ($levelsGained * 18);
    $updatedBaseMaxMp = 45 + ($updatedLevel * 10);

    $rewardUpdate = $pdo->prepare(
        'UPDATE characters
         SET xp = :updated_xp,
             xp_to_next_level = :xp_to_next_level,
             gold = gold + :gold_reward,
             level = :updated_level,
             max_hp = :updated_base_max_hp,
             max_mp = :updated_base_max_mp,
             attack = attack + :attack_increase,
             defence = defence + :defence_increase,
             hp = :updated_hp,
             mp = :updated_mp
         WHERE id = :character_id'
    );
    $rewardUpdate->execute([
        'updated_xp' => $updatedXp,
        'xp_to_next_level' => $updatedLevel * 100,
        'gold_reward' => max(0, $earnedGold),
        'updated_level' => $updatedLevel,
        'updated_base_max_hp' => $updatedBaseMaxHp,
        'updated_base_max_mp' => $updatedBaseMaxMp,
        'attack_increase' => $levelsGained * 3,
        'defence_increase' => $levelsGained * 2,
        'updated_hp' => $leveledUp ? 99999 : (int) $player['hp'],
        'updated_mp' => $leveledUp ? 99999 : (int) $player['mp'],
        'character_id' => $player['character_id'],
    ]);

    if ($leveledUp) {
        // Clamp HP/MP cleanly to the newly recalculated class+talent+gear max_hp/max_mp
        $refreshed = gameLoadPlayer($pdo, currentUserId() ?: 0);
        if ($refreshed) {
            $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :id')->execute([
                'hp' => $refreshed['max_hp'],
                'mp' => $refreshed['max_mp'],
                'id' => $player['character_id'],
            ]);
        }
    }

    return [
        'leveledUp' => $leveledUp,
        'updatedLevel' => $updatedLevel,
        'levelsGained' => $levelsGained,
    ];
}

function gamePlayerState(array $player, int $potionCount): array
{
    return [
        'name' => $player['name'],
        'heroClass' => $player['hero_class'] ?? 'knight',
        'className' => $player['class_name'] ?? 'Vanguard Knight',
        'activeTitle' => $player['active_title'] ?? 'Adventurer',
        'activeCompanion' => $player['active_companion'] ?? 'wisp',
        'highestRiftFloor' => (int) ($player['highest_rift_floor'] ?? 0),
        'level' => (int) $player['level'],
        'hp' => (int) $player['hp'],
        'maxHp' => (int) $player['max_hp'],
        'mp' => (int) ($player['mp'] ?? 60),
        'maxMp' => (int) ($player['max_mp'] ?? 60),
        'baseMaxHp' => (int) ($player['base_max_hp'] ?? $player['max_hp']),
        'baseAttack' => (int) ($player['base_attack'] ?? $player['attack']),
        'baseDefence' => (int) ($player['base_defence'] ?? $player['defence']),
        'attack' => (int) $player['attack'],
        'defence' => (int) $player['defence'],
        'critChance' => (int) ($player['crit_chance'] ?? 10),
        'lifestealPct' => (int) ($player['lifesteal_pct'] ?? 0),
        'weaponElement' => $player['weapon_element'] ?? 'none',
        'weaponVisual' => $player['weapon_visual'] ?? null,
        'shieldVisual' => $player['shield_visual'] ?? null,
        'speedMultiplier' => (float) ($player['speed_multiplier'] ?? 1.0),
        'talents' => $player['talents'] ?? [],
        'talentPoints' => (int) ($player['talent_points_available'] ?? 0),
        'xp' => (int) $player['xp'],
        'xpToNextLevel' => max(100, (int) $player['level'] * 100),
        'gold' => (int) $player['gold'],
        'potions' => $potionCount,
    ];
}
