<?php
ob_start();
ini_set('display_errors', '0');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    error_log("Game API PHP warning [{$severity}]: {$message} in {$file}:{$line}");
    return true;
});

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/game_repository.php';

function gameRespond(int $status, array $payload): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function gameAbort(PDO $pdo, int $status, string $message): never
{
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    gameRespond($status, ['ok' => false, 'error' => $message]);
}

if (!isLoggedIn()) {
    gameRespond(401, ['ok' => false, 'error' => 'Please log in to continue playing.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gameRespond(405, ['ok' => false, 'error' => 'Use POST for game actions.']);
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    gameRespond(400, ['ok' => false, 'error' => 'Invalid game request.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? '');
if (!verifyCsrfToken(is_string($csrfToken) ? $csrfToken : null, 'game_csrf_token')) {
    gameRespond(403, ['ok' => false, 'error' => 'Your game session expired. Reload the page and try again.']);
}

$action = (string) ($input['action'] ?? '');
$allowedActions = [
    'travel', 'fast_travel', 'save_position', 'open_treasure', 'solve_puzzle', 'rest_healer',
    'start_battle', 'start_rift_battle', 'attack', 'power_strike', 'cast_skill', 'defend', 'use_potion', 'run',
    'buy_item', 'upgrade_item', 'enchant_item', 'brew_alchemy', 'equip_item', 'use_inventory_item',
    'change_class', 'learn_talent', 'reset_talents', 'select_companion', 'select_title',
    'claim_world_event', 'damage_trap',
];
if (!in_array($action, $allowedActions, true)) {
    gameRespond(400, ['ok' => false, 'error' => 'Unknown game action.']);
}

function buildProgressionMeta(PDO $pdo, array $player, array $inventory, ?array $allMonsters = null, ?array $mapsById = null): array
{
    $cid = (int) $player['id'];
    $discoveries = gameLoadDiscoveries($pdo, $cid);
    $solvedPuzzles = gameLoadSolvedPuzzles($pdo, $cid);
    $defeatedIds = gameLoadDefeatedMonsterIds($pdo, $cid);
    $companions = gameSyncCompanions($pdo, $player, $discoveries, $solvedPuzzles, $defeatedIds);
    $achievements = gameSyncAchievements($pdo, $player, $discoveries, $solvedPuzzles, $defeatedIds, $inventory);

    $meta = [
        'unlockedCompanions' => $companions,
        'unlockedAchievements' => $achievements,
    ];
    if ($allMonsters !== null && $mapsById !== null) {
        $meta['bestiary'] = gameLoadBestiary($pdo, $cid, $allMonsters, $mapsById);
    }
    return $meta;
}

function buildMapTransitionPayload(PDO $pdo, array $targetMap, int $spawnX, int $spawnY, int $characterId): array
{
    $allMonsters = gameLoadAllMonsters($pdo);
    $mapMonsters = worldMonstersForMap($targetMap, $allMonsters);
    $mapTraps = worldTrapsForMap((int) $targetMap['id'], $targetMap['biome'], $targetMap['difficulty']);
    $discoveries = gameLoadDiscoveries($pdo, $characterId);

    return [
        'id' => (int) $targetMap['id'],
        'name' => $targetMap['name'],
        'region' => $targetMap['region'],
        'biome' => $targetMap['biome'],
        'level' => (int) $targetMap['level'],
        'difficulty' => $targetMap['difficulty'],
        'hasWaystone' => (bool) $targetMap['hasWaystone'],
        'x' => $spawnX,
        'y' => $spawnY,
        'monsters' => $mapMonsters,
        'traps' => $mapTraps,
        'discoveredMapIds' => $discoveries,
    ];
}

function handleSavePosition(PDO $pdo, array $player, array $mapsById, array $input): never
{
    $mapId = filter_var($input['map_id'] ?? null, FILTER_VALIDATE_INT);
    $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : NAN;
    $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : NAN;

    if (
        $mapId === false ||
        $mapId !== (int) $player['current_map_id'] ||
        !isset($mapsById[$mapId]) ||
        !is_finite($x) ||
        !is_finite($y)
    ) {
        gameAbort($pdo, 409, 'The saved location is invalid or has changed. Reload the game and try again.');
    }

    $x = max(10, min(790, (int) round($x)));
    $y = max(10, min(590, (int) round($y)));

    $savePosition = $pdo->prepare(
        'UPDATE player_progress
         SET pos_x = :pos_x, pos_y = :pos_y
         WHERE character_id = :character_id AND current_map_id = :map_id'
    );
    $savePosition->execute([
        'pos_x' => $x,
        'pos_y' => $y,
        'character_id' => $player['character_id'],
        'map_id' => $mapId,
    ]);

    $pdo->commit();
    gameRespond(200, [
        'ok' => true,
        'saved' => true,
        'mapId' => $mapId,
        'x' => $x,
        'y' => $y,
    ]);
}

function handleTravel(PDO $pdo, array $player, array $mapsById, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish or leave the current battle before travelling.');
    }

    $targetMapId = filter_var($input['target_map_id'] ?? null, FILTER_VALIDATE_INT);
    $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
    $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
    $currentMapId = (int) $player['current_map_id'];

    if ($targetMapId === false || !isset($mapsById[$targetMapId])) {
        gameAbort($pdo, 404, 'The destination map was not found.');
    }

    $graph = worldBuildGraph($mapsById);
    $matchedPortal = null;
    foreach ($graph[$currentMapId] ?? [] as $portal) {
        if ((int) $portal['targetMapId'] === $targetMapId) {
            $matchedPortal = $portal;
            break;
        }
    }

    if (!$matchedPortal) {
        gameAbort($pdo, 400, 'There is no portal to that region from your current map.');
    }

    if (hypot($x - $matchedPortal['x'], $y - $matchedPortal['y']) > 68) {
        gameAbort($pdo, 400, 'Move closer to the marked portal to travel between maps.');
    }

    $gate = $matchedPortal['gate'];
    if ($gate === 'dark_ruins' && empty($player['dark_ruins_unlocked'])) {
        gameAbort($pdo, 403, 'Kalahkan Boss (Wild Goblin) atau selesaikan Pembersihan Hutan dahulu!');
    }
    if ($gate === 'ashen_citadel' && empty($player['ashen_citadel_unlocked'])) {
        gameAbort($pdo, 403, 'Defeat the Ruins Warden to open the Ashen Citadel portal.');
    }
    if ($gate === 'astral_sanctum') {
        $defeatedIds = gameLoadDefeatedMonsterIds($pdo, (int) $player['character_id']);
        if (!in_array(9, $defeatedIds, true)) {
            gameAbort($pdo, 403, 'Defeat the Infernal Regent in Ashen Citadel to unseal the Starfall Causeway!');
        }
    }

    $spawnX = (int) $matchedPortal['spawnX'];
    $spawnY = (int) $matchedPortal['spawnY'];

    $pdo->prepare(
        'UPDATE player_progress
         SET current_map_id = :target_map_id, pos_x = :spawn_x, pos_y = :spawn_y
         WHERE character_id = :character_id AND current_map_id = :current_map_id'
    )->execute([
        'target_map_id' => $targetMapId,
        'spawn_x' => $spawnX,
        'spawn_y' => $spawnY,
        'character_id' => $player['character_id'],
        'current_map_id' => $currentMapId,
    ]);

    gameRecordDiscovery($pdo, (int) $player['character_id'], $targetMapId);
    $mapPayload = buildMapTransitionPayload($pdo, $mapsById[$targetMapId], $spawnX, $spawnY, (int) $player['character_id']);
    $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
    $meta = buildProgressionMeta($pdo, $player, $inventory);

    $pdo->commit();
    gameRespond(200, array_merge([
        'ok' => true,
        'map' => $mapPayload,
    ], $meta));
}

function handleFastTravel(PDO $pdo, array $player, array $mapsById, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'You cannot use Waystone fast travel during a battle.');
    }

    $targetMapId = filter_var($input['target_map_id'] ?? null, FILTER_VALIDATE_INT);
    if ($targetMapId === false || !isset($mapsById[$targetMapId])) {
        gameAbort($pdo, 404, 'Choose a valid Waystone destination.');
    }
    $targetMap = $mapsById[$targetMapId];
    if (empty($targetMap['hasWaystone'])) {
        gameAbort($pdo, 400, 'That location does not have an active Waystone.');
    }

    $discoveries = gameLoadDiscoveries($pdo, (int) $player['character_id']);
    if (!in_array($targetMapId, $discoveries, true) && $targetMapId !== 1) {
        gameAbort($pdo, 403, 'You must discover that Waystone on foot before fast-traveling to it.');
    }

    $spawnX = (int) ($targetMap['spawnX'] ?: 400);
    $spawnY = (int) ($targetMap['spawnY'] ?: 320);

    $pdo->prepare(
        'UPDATE player_progress
         SET current_map_id = :target_map_id, pos_x = :spawn_x, pos_y = :spawn_y
         WHERE character_id = :character_id'
    )->execute([
        'target_map_id' => $targetMapId,
        'spawn_x' => $spawnX,
        'spawn_y' => $spawnY,
        'character_id' => $player['character_id'],
    ]);

    gameRecordDiscovery($pdo, (int) $player['character_id'], $targetMapId);
    $mapPayload = buildMapTransitionPayload($pdo, $targetMap, $spawnX, $spawnY, (int) $player['character_id']);

    $pdo->commit();
    gameRespond(200, [
        'ok' => true,
        'message' => 'Waystone attuned: teleported to ' . $targetMap['name'] . '.',
        'map' => $mapPayload,
    ]);
}

function handleRestHealer(PDO $pdo, array $player, array $mapsById): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish your current battle first.');
    }

    $currentMapId = (int) $player['current_map_id'];
    $currentMap = $mapsById[$currentMapId] ?? null;
    $hasHealerNpc = false;
    foreach (worldNpcs() as $npc) {
        if ((int) $npc['mapId'] === $currentMapId && in_array($npc['role'], ['healer', 'archivist', 'elder'], true)) {
            $hasHealerNpc = true;
            break;
        }
    }

    if (!$hasHealerNpc && empty($currentMap['hasWaystone'])) {
        gameAbort($pdo, 403, 'Rest is only available at a Sanctuary Healer or Waystone.');
    }

    $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :id')->execute([
        'hp' => (int) $player['max_hp'],
        'mp' => (int) $player['max_mp'],
        'id' => $player['character_id'],
    ]);

    $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
    $potions = gameLoadPotions($pdo, (int) $player['character_id']);
    $pdo->commit();

    gameRespond(200, [
        'ok' => true,
        'message' => 'Sanctuary blessing received! Your HP and MP are fully restored.',
        'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
    ]);
}

function handleHeroEvolutionAction(PDO $pdo, array $player, string $action, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish your current battle before adjusting hero specialization.');
    }

    $cid = (int) $player['character_id'];

    if ($action === 'change_class') {
        $classKey = (string) ($input['class_key'] ?? '');
        $classes = evolutionClasses();
        if (!isset($classes[$classKey])) {
            gameAbort($pdo, 400, 'Choose a valid Hero Class.');
        }
        $pdo->prepare('UPDATE characters SET hero_class = :hc WHERE id = :id')
            ->execute(['hc' => $classKey, 'id' => $cid]);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :id')->execute([
            'hp' => min((int) $updatedPlayer['max_hp'], max(1, (int) $updatedPlayer['hp'])),
            'mp' => min((int) $updatedPlayer['max_mp'], max(1, (int) $updatedPlayer['mp'])),
            'id' => $cid,
        ]);
        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => 'Awakened as ' . $classes[$classKey]['name'] . '!',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
        ]);
    }

    if ($action === 'learn_talent') {
        $tKey = (string) ($input['talent_key'] ?? '');
        $talentsDef = evolutionTalents();
        if (!isset($talentsDef[$tKey])) {
            gameAbort($pdo, 400, 'Unknown talent node.');
        }
        if ((int) $player['talent_points_available'] <= 0) {
            gameAbort($pdo, 409, 'No unspent Talent Points remaining. Level up to earn more!');
        }
        $currentRank = (int) ($player['talents'][$tKey] ?? 0);
        if ($currentRank >= (int) $talentsDef[$tKey]['maxRank']) {
            gameAbort($pdo, 409, $talentsDef[$tKey]['name'] . ' is already at maximum rank!');
        }

        $pdo->prepare(
            'INSERT INTO character_talents (character_id, talent_key, rank)
             VALUES (:cid, :tkey, 1)
             ON DUPLICATE KEY UPDATE rank = rank + 1'
        )->execute(['cid' => $cid, 'tkey' => $tKey]);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => 'Learned ' . $talentsDef[$tKey]['name'] . ' (Rank ' . ($currentRank + 1) . ')!',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    if ($action === 'reset_talents') {
        $pdo->prepare('DELETE FROM character_talents WHERE character_id = :cid')->execute(['cid' => $cid]);
        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :id')->execute([
            'hp' => $updatedPlayer['hp'],
            'mp' => $updatedPlayer['mp'],
            'id' => $cid,
        ]);
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => 'All Talent Points have been refunded.',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    if ($action === 'select_companion') {
        $cKey = (string) ($input['companion_key'] ?? '');
        $companions = evolutionCompanions();
        if (!isset($companions[$cKey])) {
            gameAbort($pdo, 404, 'Unknown companion familiar.');
        }
        $inventory = gameLoadInventory($pdo, $cid);
        $meta = buildProgressionMeta($pdo, $player, $inventory);
        if (!in_array($cKey, $meta['unlockedCompanions'], true)) {
            gameAbort($pdo, 403, 'You have not unlocked ' . $companions[$cKey]['name'] . ' yet.');
        }
        $pdo->prepare('UPDATE characters SET active_companion = :ckey WHERE id = :id')
            ->execute(['ckey' => $cKey, 'id' => $cid]);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => $companions[$cKey]['name'] . ' now travels beside you!',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'unlockedCompanions' => $meta['unlockedCompanions'],
        ]);
    }

    if ($action === 'select_title') {
        $title = trim((string) ($input['title'] ?? 'Adventurer'));
        $inventory = gameLoadInventory($pdo, $cid);
        $meta = buildProgressionMeta($pdo, $player, $inventory);
        $allowedTitles = ['Adventurer'];
        $achDefs = evolutionAchievements();
        foreach ($meta['unlockedAchievements'] as $akey) {
            if (isset($achDefs[$akey])) {
                $allowedTitles[] = $achDefs[$akey]['title'];
            }
        }
        if (!in_array($title, $allowedTitles, true)) {
            gameAbort($pdo, 403, 'Unlock the corresponding achievement to equip that title.');
        }

        $pdo->prepare('UPDATE characters SET active_title = :t WHERE id = :id')
            ->execute(['t' => $title, 'id' => $cid]);
        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => 'Equipped Hero Title: ' . $title . '!',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
        ]);
    }

    gameAbort($pdo, 400, 'Unsupported evolution action.');
}

function handleClaimWorldEvent(PDO $pdo, array $player, array $mapsById, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish your battle first.');
    }

    $eventType = (string) ($input['event_type'] ?? '');
    $currentMapId = (int) $player['current_map_id'];
    $currentMap = $mapsById[$currentMapId] ?? null;
    if (!$currentMap || $currentMap['difficulty'] === 'Safe') {
        gameAbort($pdo, 403, 'No wild events occur inside safe sanctuaries.');
    }

    // Cooldown per map event to prevent spam
    $cooldownKey = $eventType . ':' . $currentMapId;
    $lastEvents = $_SESSION['world_event_claims'] ?? [];
    $lastAt = is_array($lastEvents) ? (float) ($lastEvents[$cooldownKey] ?? 0) : 0.0;
    if (microtime(true) - $lastAt < 25.0) {
        gameAbort($pdo, 429, 'That world event has already faded.');
    }
    if (!is_array($_SESSION['world_event_claims'] ?? null)) {
        $_SESSION['world_event_claims'] = [];
    }
    $_SESSION['world_event_claims'][$cooldownKey] = microtime(true);

    $cid = (int) $player['character_id'];
    $mapLvl = max(1, (int) $currentMap['level']);

    if ($eventType === 'treasure_goblin') {
        $goldGain = (int) round((45 + $mapLvl * 16) * (1 + $player['gold_bonus_pct'] / 100));
        $xpGain = 25 + $mapLvl * 10;
        $materials = [4, 26, 27, 28, 29, 6, 30];
        $matId = $materials[min(count($materials) - 1, (int) floor($mapLvl / 4))];

        $lvlRes = gameAwardXpAndGold($pdo, $player, $xpGain, $goldGain);
        gameGrantInventoryItem($pdo, $cid, $matId, 1);

        $nameStmt = $pdo->prepare('SELECT name FROM items WHERE id = :id');
        $nameStmt->execute(['id' => $matId]);
        $matName = (string) ($nameStmt->fetchColumn() ?: 'Material');

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'leveled_up' => $lvlRes['leveledUp'],
            'message' => "Caught the Treasure Goblin! +{$goldGain} Gold, +{$xpGain} XP, +1 {$matName}!",
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    if ($eventType === 'fortune_shrine') {
        $choice = (string) ($input['choice'] ?? 'blessing');
        if ($choice === 'sacrifice') {
            $hpCost = max(5, (int) round($player['max_hp'] * 0.22));
            $newHp = max(1, (int) $player['hp'] - $hpCost);
            $goldGain = 70 + $mapLvl * 20;
            $pdo->prepare('UPDATE characters SET hp = :hp, gold = gold + :g WHERE id = :id')
                ->execute(['hp' => $newHp, 'g' => $goldGain, 'id' => $cid]);
            $GrantMatId = ($mapLvl >= 12) ? 5 : 4;
            gameGrantInventoryItem($pdo, $cid, $GrantMatId, 2);
            $msg = "Blood Pact accepted (-{$hpCost} HP): gained +{$goldGain} Gold and 2× Forge Materials!";
        } else {
            $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :id')
                ->execute(['hp' => $player['max_hp'], 'mp' => $player['max_mp'], 'id' => $cid]);
            $msg = 'Shrine of Radiance blessed you: 100% HP and MP restored!';
        }

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => $msg,
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    gameAbort($pdo, 400, 'Unknown world event.');
}

function handleSolvePuzzle(PDO $pdo, array $player, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish your battle before interacting with ancient mechanisms.');
    }

    $puzzleKey = (string) ($input['puzzle_key'] ?? '');
    $puzzles = worldPuzzles();
    if (!isset($puzzles[$puzzleKey])) {
        gameAbort($pdo, 404, 'Unknown ancient mechanism.');
    }

    $puzzle = $puzzles[$puzzleKey];
    if ((int) $player['current_map_id'] !== (int) $puzzle['mapId']) {
        gameAbort($pdo, 403, 'You are not at the location of this puzzle.');
    }

    $solvedStmt = $pdo->prepare(
        'SELECT 1 FROM player_puzzles WHERE character_id = :cid AND puzzle_key = :pkey LIMIT 1'
    );
    $solvedStmt->execute([
        'cid' => $player['character_id'],
        'pkey' => $puzzleKey,
    ]);
    if ($solvedStmt->fetchColumn()) {
        $pdo->commit();
        gameRespond(200, [
            'ok' => true,
            'alreadySolved' => true,
            'message' => 'This ancient mechanism has already been solved.',
        ]);
    }

    $attempt = $input['attempt'] ?? null;
    $solved = false;

    if ($puzzle['type'] === 'sequence') {
        $attemptArr = is_array($attempt) ? array_values(array_map('intval', $attempt)) : [];
        $solved = ($attemptArr === $puzzle['solution']);
    } elseif ($puzzle['type'] === 'lights_out') {
        $stateArr = is_array($attempt) ? array_values(array_map('boolval', $attempt)) : [];
        $solved = count($stateArr) === 4 && !in_array(false, $stateArr, true);
    } elseif ($puzzle['type'] === 'riddle') {
        $choiceIndex = filter_var($attempt, FILTER_VALIDATE_INT);
        $solved = ($choiceIndex !== false && (int) $choiceIndex === (int) $puzzle['answerIndex']);
    }

    if (!$solved) {
        gameAbort($pdo, 400, 'The runes flicker and reset—that alignment was not right.');
    }

    $pdo->prepare('INSERT INTO player_puzzles (character_id, puzzle_key) VALUES (:cid, :pkey)')
        ->execute(['cid' => $player['character_id'], 'pkey' => $puzzleKey]);

    $xpReward = (int) round((int) $puzzle['xpReward'] * (1 + $player['xp_bonus_pct'] / 100));
    $goldReward = (int) round((int) $puzzle['goldReward'] * (1 + $player['gold_bonus_pct'] / 100));
    $levelResult = gameAwardXpAndGold($pdo, $player, $xpReward, $goldReward);

    $itemRewardName = null;
    if (!empty($puzzle['itemRewardId'])) {
        $itemId = (int) $puzzle['itemRewardId'];
        $qty = max(1, (int) ($puzzle['itemRewardQty'] ?? 1));
        gameGrantInventoryItem($pdo, (int) $player['character_id'], $itemId, $qty);
        $nameStmt = $pdo->prepare('SELECT name FROM items WHERE id = :id LIMIT 1');
        $nameStmt->execute(['id' => $itemId]);
        $itemName = $nameStmt->fetchColumn();
        if ($itemName) {
            $itemRewardName = $qty . '× ' . $itemName;
        }
    }

    $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
    $potions = gameLoadPotions($pdo, (int) $player['character_id']);
    $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
    $solvedPuzzles = gameLoadSolvedPuzzles($pdo, (int) $player['character_id']);
    $meta = buildProgressionMeta($pdo, $updatedPlayer, $inventory);
    $pdo->commit();

    $msg = $puzzle['title'] . ' solved! +' . $xpReward . ' XP, +' . $goldReward . ' Gold'
        . ($itemRewardName ? ', +' . $itemRewardName : '') . '.';

    gameRespond(200, array_merge([
        'ok' => true,
        'alreadySolved' => false,
        'puzzleKey' => $puzzleKey,
        'leveled_up' => $levelResult['leveledUp'],
        'message' => $msg,
        'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
        'inventory' => $inventory,
        'solvedPuzzles' => $solvedPuzzles,
    ], $meta));
}

function handleDamageTrap(PDO $pdo, array $player, array $mapsById, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish the current battle before taking trap damage.');
    }

    $trapMapId = filter_var($input['map_id'] ?? null, FILTER_VALIDATE_INT);
    $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
    $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
    $trapKey = (string) ($input['trap_key'] ?? '');

    if ($trapMapId === false || $trapMapId !== (int) $player['current_map_id'] || !isset($mapsById[$trapMapId])) {
        gameAbort($pdo, 400, 'That trap is not active at your current location.');
    }

    $currentMap = $mapsById[$trapMapId];
    $mapTraps = worldTrapsForMap($trapMapId, $currentMap['biome'], $currentMap['difficulty']);
    $matchedTrap = null;
    foreach ($mapTraps as $t) {
        if ($t['id'] === $trapKey) {
            $matchedTrap = $t;
            break;
        }
    }

    if (!$matchedTrap || hypot($x - $matchedTrap['x'], $y - $matchedTrap['y']) > 42) {
        gameAbort($pdo, 400, 'That trap is not active at your current location.');
    }

    $trapCooldownKey = $trapMapId . ':' . $trapKey;
    $lastTrapHits = $_SESSION['last_trap_hits'] ?? [];
    $lastTrapHitAt = is_array($lastTrapHits) ? (float) ($lastTrapHits[$trapCooldownKey] ?? 0) : 0.0;
    if (microtime(true) - $lastTrapHitAt < 1.4) {
        gameAbort($pdo, 429, 'The hazard is still recharging.');
    }

    if (!is_array($_SESSION['last_trap_hits'] ?? null)) {
        $_SESSION['last_trap_hits'] = [];
    }
    $_SESSION['last_trap_hits'][$trapCooldownKey] = microtime(true);

    $damage = max(8, (int) ($matchedTrap['damage'] ?? 12));
    $remainingHp = max(0, (int) $player['hp'] - $damage);
    $defeated = $remainingHp === 0;

    if ($defeated) {
        $pdo->prepare('UPDATE characters SET hp = 1 WHERE id = :character_id')
            ->execute(['character_id' => $player['character_id']]);
        $pdo->prepare('UPDATE player_progress SET current_map_id = 1, pos_x = 400, pos_y = 320 WHERE character_id = :character_id')
            ->execute(['character_id' => $player['character_id']]);
    } else {
        $pdo->prepare('UPDATE characters SET hp = :hp WHERE id = :character_id')
            ->execute(['hp' => $remainingHp, 'character_id' => $player['character_id']]);
        $pdo->prepare('UPDATE player_progress SET pos_x = :pos_x, pos_y = :pos_y WHERE character_id = :character_id AND current_map_id = :map_id')
            ->execute([
                'pos_x' => (int) round($x),
                'pos_y' => (int) round($y),
                'character_id' => $player['character_id'],
                'map_id' => $trapMapId,
            ]);
    }

    $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
    $potions = gameLoadPotions($pdo, (int) $player['character_id']);
    $respawnPayload = $defeated
        ? buildMapTransitionPayload($pdo, $mapsById[1], 400, 320, (int) $player['character_id'])
        : null;
    $pdo->commit();

    gameRespond(200, [
        'ok' => true,
        'result' => $defeated ? 'defeat' : 'damaged',
        'damage' => $damage,
        'message' => $defeated
            ? 'The hazard dealt ' . $damage . ' damage. You were rescued back to Emerald Village with 1 HP.'
            : 'Environmental hazard dealt ' . $damage . ' damage!',
        'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
        'map' => $respawnPayload,
    ]);
}

function handleOpenTreasure(PDO $pdo, array $player, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish the current battle before opening the Treasure Chest.');
    }

    $currentMapId = (int) $player['current_map_id'];
    $treasureKey = (string) ($input['treasure_key'] ?? '');
    $treasures = worldTreasures();

    $matchedChest = null;
    if ($treasureKey !== '' && isset($treasures[$treasureKey])) {
        $matchedChest = $treasures[$treasureKey];
    } else {
        foreach ($treasures as $chest) {
            if ((int) $chest['mapId'] === $currentMapId) {
                $matchedChest = $chest;
                break;
            }
        }
    }

    if (!$matchedChest || (int) $matchedChest['mapId'] !== $currentMapId) {
        gameAbort($pdo, 403, 'There is no treasure chest at this location.');
    }

    $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
    $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
    if (hypot($x - $matchedChest['x'], $y - $matchedChest['y']) > 68) {
        gameAbort($pdo, 400, 'Move closer to the Treasure Chest first.');
    }

    $openedCheck = $pdo->prepare(
        'SELECT id FROM player_treasures
         WHERE character_id = :character_id AND treasure_key = :treasure_key
         LIMIT 1'
    );
    $openedCheck->execute([
        'character_id' => $player['character_id'],
        'treasure_key' => $matchedChest['key'],
    ]);
    if ($openedCheck->fetchColumn()) {
        $pdo->commit();
        gameRespond(200, [
            'ok' => true,
            'alreadyOpened' => true,
            'treasureKey' => $matchedChest['key'],
            'message' => 'This Treasure Chest has already been opened.',
        ]);
    }

    $pdo->prepare('INSERT INTO player_treasures (character_id, treasure_key) VALUES (:character_id, :treasure_key)')
        ->execute(['character_id' => $player['character_id'], 'treasure_key' => $matchedChest['key']]);

    $itemId = (int) $matchedChest['itemId'];
    $itemQty = max(1, (int) $matchedChest['qty']);
    $goldAmount = (int) round(max(10, (int) $matchedChest['gold']) * (1 + $player['gold_bonus_pct'] / 100));

    gameGrantInventoryItem($pdo, (int) $player['character_id'], $itemId, $itemQty);

    $nameStmt = $pdo->prepare('SELECT name FROM items WHERE id = :id LIMIT 1');
    $nameStmt->execute(['id' => $itemId]);
    $itemName = (string) ($nameStmt->fetchColumn() ?: 'Supply');

    $pdo->prepare('UPDATE characters SET gold = gold + :gold WHERE id = :character_id')
        ->execute(['gold' => $goldAmount, 'character_id' => $player['character_id']]);

    $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
    $potions = gameLoadPotions($pdo, (int) $player['character_id']);
    $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
    $openedTreasures = gameLoadOpenedTreasures($pdo, (int) $player['character_id']);
    $pdo->commit();

    gameRespond(200, [
        'ok' => true,
        'alreadyOpened' => false,
        'treasureKey' => $matchedChest['key'],
        'openedTreasures' => $openedTreasures,
        'message' => "Treasure claimed: +{$goldAmount} Gold and +{$itemQty} {$itemName}!",
        'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
        'inventory' => $inventory,
    ]);
}

function handleInventoryAction(PDO $pdo, array $player, array $mapsById, string $action, array $input): never
{
    if (!empty($_SESSION['active_battle'])) {
        gameAbort($pdo, 409, 'Finish the current battle before changing, enchanting, or brewing items.');
    }

    $cid = (int) $player['character_id'];
    $currentMapId = (int) $player['current_map_id'];
    $currentMap = $mapsById[$currentMapId] ?? null;

    // Alchemy Brewing Action
    if ($action === 'brew_alchemy') {
        $canBrewHere = ($currentMap && $currentMap['difficulty'] === 'Safe') || in_array($currentMapId, [1, 8, 29, 38], true);
        if (!$canBrewHere) {
            gameAbort($pdo, 403, 'Brewing requires a Sanctuary or Apothecary (such as Emerald Village or Wren\'s Hermitage).');
        }
        $recipeKey = (string) ($input['recipe_key'] ?? '');
        $matchedRecipe = null;
        foreach (evolutionAlchemyRecipes() as $rec) {
            if ($rec['key'] === $recipeKey) {
                $matchedRecipe = $rec;
                break;
            }
        }
        if (!$matchedRecipe) {
            gameAbort($pdo, 404, 'Unknown alchemy formula.');
        }

        if ((int) $player['gold'] < (int) $matchedRecipe['goldCost']) {
            gameAbort($pdo, 409, 'Need ' . $matchedRecipe['goldCost'] . ' Gold to brew ' . $matchedRecipe['resultName'] . '.');
        }

        $matStmt = $pdo->prepare(
            'SELECT id, quantity FROM inventory
             WHERE character_id = :cid AND item_id = :mid AND quantity > 0
             ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $matStmt->execute(['cid' => $cid, 'mid' => $matchedRecipe['materialId']]);
        $matRow = $matStmt->fetch();
        if (!$matRow || (int) $matRow['quantity'] < (int) $matchedRecipe['materialQty']) {
            gameAbort($pdo, 409, 'Requires ' . $matchedRecipe['materialQty'] . '× ' . $matchedRecipe['materialName'] . '.');
        }

        $pdo->prepare('UPDATE inventory SET quantity = :q WHERE id = :id')
            ->execute(['q' => (int) $matRow['quantity'] - (int) $matchedRecipe['materialQty'], 'id' => $matRow['id']]);
        $pdo->prepare('UPDATE characters SET gold = gold - :g WHERE id = :cid AND gold >= :mg')
            ->execute(['g' => $matchedRecipe['goldCost'], 'cid' => $cid, 'mg' => $matchedRecipe['goldCost']]);

        gameGrantInventoryItem($pdo, $cid, (int) $matchedRecipe['resultItemId'], (int) $matchedRecipe['resultQty']);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'brewed' => true,
            'message' => 'Brewed ' . $matchedRecipe['resultQty'] . '× ' . $matchedRecipe['resultName'] . '!',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    $itemId = filter_var($input['item_id'] ?? null, FILTER_VALIDATE_INT);
    if ($itemId === false || $itemId < 1) {
        gameAbort($pdo, 400, 'Choose a valid item.');
    }

    // Runestone Enchanting & Rarity Promotion
    if ($action === 'enchant_item') {
        $canForgeHere = ($currentMap && $currentMap['difficulty'] === 'Safe') || in_array($currentMapId, [1, 29, 43], true);
        if (!$canForgeHere) {
            gameAbort($pdo, 403, 'Return to a Forge or Safe Haven to enchant gear.');
        }

        $element = (string) ($input['element'] ?? 'fire');
        $runes = evolutionRunes();
        if (!isset($runes[$element])) {
            gameAbort($pdo, 400, 'Choose a valid Elemental Runestone.');
        }
        $rune = $runes[$element];

        $invStmt = $pdo->prepare(
            'SELECT inv.id AS inv_id, inv.rarity, inv.affix_key, i.name, i.type
             FROM inventory inv
             INNER JOIN items i ON i.id = inv.item_id
             WHERE inv.character_id = :cid AND inv.item_id = :iid AND inv.quantity > 0
             ORDER BY inv.id LIMIT 1 FOR UPDATE'
        );
        $invStmt->execute(['cid' => $cid, 'iid' => $itemId]);
        $owned = $invStmt->fetch();
        if (!$owned || !gameIsEquipmentType($owned['type'])) {
            gameAbort($pdo, 404, 'Choose an owned weapon, shield, armor, or relic to enchant.');
        }

        $smithRank = (int) ($player['talents']['master_smith'] ?? 0);
        $goldCost = max(20, (int) round($rune['goldCost'] * max(0.5, 1.0 - $smithRank * 0.10)));
        if ((int) $player['gold'] < $goldCost) {
            gameAbort($pdo, 409, "Need {$goldCost} Gold to socket {$rune['name']}.");
        }

        $matStmt = $pdo->prepare(
            'SELECT id, quantity FROM inventory
             WHERE character_id = :cid AND item_id = :mid AND quantity > 0
             ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $matStmt->execute(['cid' => $cid, 'mid' => $rune['materialId']]);
        $matRow = $matStmt->fetch();
        if (!$matRow || (int) $matRow['quantity'] < 1) {
            gameAbort($pdo, 409, "Requires 1× {$rune['materialName']} to socket {$rune['name']}.");
        }

        $pdo->prepare('UPDATE inventory SET quantity = :q WHERE id = :id')
            ->execute(['q' => (int) $matRow['quantity'] - 1, 'id' => $matRow['id']]);
        $pdo->prepare('UPDATE characters SET gold = gold - :g WHERE id = :cid AND gold >= :mg')
            ->execute(['g' => $goldCost, 'cid' => $cid, 'mg' => $goldCost]);

        // Promote rarity one step up to Legendary & roll an affix!
        $rarityLadder = ['common' => 'uncommon', 'uncommon' => 'rare', 'rare' => 'epic', 'epic' => 'legendary', 'legendary' => 'legendary'];
        $nextRarity = $rarityLadder[$owned['rarity'] ?? 'common'] ?? 'uncommon';
        $affixKeys = array_keys(evolutionAffixes());
        $rolledAffix = $affixKeys[random_int(0, count($affixKeys) - 1)];

        $pdo->prepare(
            'UPDATE inventory SET enchant_element = :el, rarity = :rar, affix_key = :aff WHERE id = :id'
        )->execute([
            'el' => $element,
            'rar' => $nextRarity,
            'aff' => $rolledAffix,
            'id' => $owned['inv_id'],
        ]);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $meta = buildProgressionMeta($pdo, $updatedPlayer, $inventory);
        $pdo->commit();

        $affixLabel = evolutionAffixes()[$rolledAffix]['label'];
        gameRespond(200, array_merge([
            'ok' => true,
            'upgraded' => true,
            'message' => "Infused {$rune['name']}! {$owned['name']} {$affixLabel} is now " . ucfirst($nextRarity) . "!",
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ], $meta));
    }

    if ($action === 'buy_item') {
        $merchantMaps = [1, 29, 38];
        if (!in_array($currentMapId, $merchantMaps, true)) {
            gameAbort($pdo, 403, 'Visit a Merchant in Emerald Village, Mirage Oasis, or Wren\'s Hermitage to purchase supplies.');
        }

        $itemStatement = $pdo->prepare(
            'SELECT id, name, type, price
             FROM items
             WHERE id = :item_id AND price > 0 AND type IN ("potion", "weapon", "shield", "armor", "relic")
             LIMIT 1'
        );
        $itemStatement->execute(['item_id' => $itemId]);
        $item = $itemStatement->fetch();
        if (!$item) {
            gameAbort($pdo, 404, 'That item is not available for purchase.');
        }

        if (gameIsEquipmentType($item['type'])) {
            $ownedEquip = $pdo->prepare(
                'SELECT quantity FROM inventory WHERE character_id = :cid AND item_id = :iid AND quantity > 0 LIMIT 1 FOR UPDATE'
            );
            $ownedEquip->execute(['cid' => $cid, 'iid' => $item['id']]);
            if ($ownedEquip->fetch()) {
                gameAbort($pdo, 409, 'You already own ' . $item['name'] . '! Use the Forge / Upgrade tab to strengthen it instead.');
            }
        }

        $price = max(0, (int) $item['price']);
        if ((int) $player['gold'] < $price) {
            gameAbort($pdo, 409, 'You do not have enough Gold for ' . $item['name'] . '.');
        }

        $deductGold = $pdo->prepare(
            'UPDATE characters SET gold = gold - :price WHERE id = :character_id AND gold >= :minimum_gold'
        );
        $deductGold->execute(['price' => $price, 'character_id' => $cid, 'minimum_gold' => $price]);
        if ($deductGold->rowCount() !== 1) {
            gameAbort($pdo, 409, 'Your Gold changed. Please try again.');
        }

        gameGrantInventoryItem($pdo, $cid, (int) $item['id'], 1);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => gameIsEquipmentType($item['type'])
                ? 'Acquired ' . $item['name'] . '! Equip it and temper/enchant it at the Forge.'
                : 'Purchased ' . $item['name'] . '.',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    if ($action === 'upgrade_item') {
        $canForgeHere = ($currentMap && $currentMap['difficulty'] === 'Safe') || in_array($currentMapId, [1, 29, 43], true);
        if (!$canForgeHere) {
            gameAbort($pdo, 403, 'Return to Garrick in Emerald Village, a Safe Haven, or Foundry Floor to forge upgrades.');
        }

        $invStmt = $pdo->prepare(
            'SELECT inv.id AS inv_id, inv.upgrade_level, inv.is_equipped,
                    i.id, i.name, i.type, i.tier, i.price, i.attack_bonus, i.defence_bonus, i.hp_bonus, i.upgrade_material_id
             FROM inventory inv
             INNER JOIN items i ON i.id = inv.item_id
             WHERE inv.character_id = :cid AND inv.item_id = :iid AND inv.quantity > 0
             ORDER BY inv.id LIMIT 1 FOR UPDATE'
        );
        $invStmt->execute(['cid' => $cid, 'iid' => $itemId]);
        $owned = $invStmt->fetch();

        if (!$owned || !gameIsEquipmentType($owned['type'])) {
            gameAbort($pdo, 404, 'You must own a piece of equipment to upgrade it.');
        }

        $currentUpgrade = (int) $owned['upgrade_level'];
        if ($currentUpgrade >= 10) {
            gameAbort($pdo, 409, $owned['name'] . ' has already reached maximum +10 mastery!');
        }

        $smithRank = (int) ($player['talents']['master_smith'] ?? 0);
        $cost = gameItemUpgradeCost($owned, $currentUpgrade, $smithRank);
        if ((int) $player['gold'] < $cost['goldCost']) {
            gameAbort($pdo, 409, 'Need ' . $cost['goldCost'] . ' Gold to forge +' . $cost['nextLevel'] . '.');
        }

        if ($cost['materialId'] !== null && $cost['materialQty'] > 0) {
            $matStmt = $pdo->prepare(
                'SELECT inv.id, inv.quantity FROM inventory inv
                 WHERE inv.character_id = :cid AND inv.item_id = :mid AND inv.quantity > 0
                 ORDER BY inv.id LIMIT 1 FOR UPDATE'
            );
            $matStmt->execute(['cid' => $cid, 'mid' => $cost['materialId']]);
            $matRow = $matStmt->fetch();
            if (!$matRow || (int) $matRow['quantity'] < $cost['materialQty']) {
                $nameCheck = $pdo->prepare('SELECT name FROM items WHERE id = :id');
                $nameCheck->execute(['id' => $cost['materialId']]);
                $matName = (string) ($nameCheck->fetchColumn() ?: 'Forge Material');
                gameAbort($pdo, 409, 'Requires ' . $cost['materialQty'] . '× ' . $matName . ' to temper +' . $cost['nextLevel'] . '.');
            }
            $pdo->prepare('UPDATE inventory SET quantity = :qty WHERE id = :id')
                ->execute(['qty' => (int) $matRow['quantity'] - $cost['materialQty'], 'id' => $matRow['id']]);
        }

        $deductGold = $pdo->prepare(
            'UPDATE characters SET gold = gold - :cost WHERE id = :cid AND gold >= :min_cost'
        );
        $deductGold->execute(['cost' => $cost['goldCost'], 'cid' => $cid, 'min_cost' => $cost['goldCost']]);
        if ($deductGold->rowCount() !== 1) {
            gameAbort($pdo, 409, 'Your Gold changed. Please try upgrading again.');
        }

        $pdo->prepare('UPDATE inventory SET upgrade_level = :lvl WHERE id = :inv_id')
            ->execute(['lvl' => $cost['nextLevel'], 'inv_id' => $owned['inv_id']]);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $meta = buildProgressionMeta($pdo, $updatedPlayer, $inventory);
        $pdo->commit();

        gameRespond(200, array_merge([
            'ok' => true,
            'upgraded' => true,
            'message' => 'Forged ' . $owned['name'] . ' +' . $cost['nextLevel'] . '!',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ], $meta));
    }

    $itemStatement = $pdo->prepare(
        'SELECT id, name, type, hp_restore, mp_restore FROM items WHERE id = :item_id LIMIT 1'
    );
    $itemStatement->execute(['item_id' => $itemId]);
    $item = $itemStatement->fetch();
    if (!$item) {
        gameAbort($pdo, 404, 'That item could not be found.');
    }

    if ($action === 'equip_item') {
        $equip = filter_var($input['equip'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($equip === null || !gameIsEquipmentType($item['type'])) {
            gameAbort($pdo, 400, 'Only weapons, shields, armors, or relics can be equipped.');
        }

        $ownedStatement = $pdo->prepare(
            'SELECT id FROM inventory WHERE character_id = :character_id AND item_id = :item_id AND quantity > 0 ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $ownedStatement->execute(['character_id' => $cid, 'item_id' => $itemId]);
        $ownedInventory = $ownedStatement->fetch();
        if (!$ownedInventory) {
            gameAbort($pdo, 409, 'You do not own that equipment.');
        }

        if ($equip) {
            $pdo->prepare(
                'UPDATE inventory owned
                 INNER JOIN items owned_item ON owned_item.id = owned.item_id
                 SET owned.is_equipped = 0
                 WHERE owned.character_id = :character_id AND owned.is_equipped = 1 AND owned_item.type = :item_type'
            )->execute(['character_id' => $cid, 'item_type' => $item['type']]);

            $pdo->prepare('UPDATE inventory SET is_equipped = 1 WHERE id = :inventory_id AND quantity > 0')
                ->execute(['inventory_id' => $ownedInventory['id']]);
        } else {
            $pdo->prepare('UPDATE inventory SET is_equipped = 0 WHERE character_id = :character_id AND item_id = :item_id')
                ->execute(['character_id' => $cid, 'item_id' => $itemId]);
        }

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :id')->execute([
            'hp' => $updatedPlayer['hp'],
            'mp' => $updatedPlayer['mp'],
            'id' => $cid,
        ]);

        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();

        gameRespond(200, [
            'ok' => true,
            'message' => $equip ? 'Equipped ' . $item['name'] . '.' : 'Unequipped ' . $item['name'] . '.',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    if ($item['type'] !== 'potion') {
        gameAbort($pdo, 400, 'That item cannot be consumed.');
    }
    $needsHp = (int) $player['hp'] < (int) $player['max_hp'] && (int) $item['hp_restore'] > 0;
    $needsMp = (int) $player['mp'] < (int) $player['max_mp'] && (int) ($item['mp_restore'] ?? 0) > 0;
    if (!$needsHp && !$needsMp) {
        gameAbort($pdo, 409, 'Your HP and MP are already full.');
    }

    $potionRows = $pdo->prepare(
        'SELECT id, quantity FROM inventory WHERE character_id = :character_id AND item_id = :item_id AND quantity > 0 ORDER BY id FOR UPDATE'
    );
    $potionRows->execute(['character_id' => $cid, 'item_id' => $itemId]);
    $potionRow = $potionRows->fetch();
    if (!$potionRow) {
        gameAbort($pdo, 409, 'You do not have any ' . $item['name'] . ' left.');
    }

    $wardenMult = ($player['hero_class'] === 'warden') ? 1.25 : 1.0;
    $healHp = min((int) round((int) $item['hp_restore'] * $wardenMult), (int) $player['max_hp'] - (int) $player['hp']);
    $healMp = min((int) round((int) ($item['mp_restore'] ?? 0) * $wardenMult), (int) $player['max_mp'] - (int) $player['mp']);

    $pdo->prepare('UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id')
        ->execute(['quantity' => (int) $potionRow['quantity'] - 1, 'inventory_id' => $potionRow['id']]);
    $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :character_id')
        ->execute([
            'hp' => (int) $player['hp'] + max(0, $healHp),
            'mp' => (int) $player['mp'] + max(0, $healMp),
            'character_id' => $cid,
        ]);

    $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
    $potions = gameLoadPotions($pdo, $cid);
    $inventory = gameLoadInventory($pdo, $cid);
    $pdo->commit();

    $parts = [];
    if ($healHp > 0) $parts[] = "+{$healHp} HP";
    if ($healMp > 0) $parts[] = "+{$healMp} MP";

    gameRespond(200, [
        'ok' => true,
        'message' => 'Used ' . $item['name'] . ' (' . implode(', ', $parts) . ').',
        'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
        'inventory' => $inventory,
    ]);
}

function handleStartBattle(PDO $pdo, array $player, array $mapsById, array $questChain, string $action, array $input): never
{
    $currentMapId = (int) $player['current_map_id'];
    $currentMap = $mapsById[$currentMapId] ?? null;
    $allMonsters = gameLoadAllMonsters($pdo);
    $isRift = ($action === 'start_rift_battle');
    $riftFloor = 0;
    $riftModifier = null;

    if ($isRift) {
        $maxAllowedFloor = (int) ($player['highest_rift_floor'] ?? 0) + 1;
        $requestedFloor = filter_var($input['floor'] ?? $maxAllowedFloor, FILTER_VALIDATE_INT);
        $riftFloor = ($requestedFloor === false) ? $maxAllowedFloor : max(1, min($maxAllowedFloor, (int) $requestedFloor));
        $riftCfg = evolutionRiftFloorConfig($riftFloor, $allMonsters);
        $monster = $riftCfg['monster'];
        $riftModifier = $riftCfg['modifier'];
        $biome = 'astral';
    } else {
        if (!$currentMap || $currentMap['difficulty'] === 'Safe') {
            gameAbort($pdo, 409, 'This sanctuary is peaceful—there are no monsters to fight here.');
        }

        $monsterId = filter_var($input['monster_id'] ?? null, FILTER_VALIDATE_INT);
        if ($monsterId === false || $monsterId < 1) {
            gameAbort($pdo, 400, 'Invalid monster encounter.');
        }

        $availableMonsters = worldMonstersForMap($currentMap, $allMonsters);
        $monster = null;
        foreach ($availableMonsters as $m) {
            if ((int) $m['id'] === $monsterId) {
                $monster = $m;
                break;
            }
        }
        if (!$monster) {
            gameAbort($pdo, 404, 'That monster does not inhabit this area.');
        }
        if (!empty($monster['isBoss'])) {
            $defeatedIds = gameLoadDefeatedMonsterIds($pdo, (int) $player['character_id']);
            if (in_array((int) $monster['id'], $defeatedIds, true)) {
                gameAbort($pdo, 409, $monster['name'] . ' has already been vanquished.');
            }
        }
        $biome = (string) $currentMap['biome'];
    }

    if ((int) $player['hp'] <= 0) {
        gameAbort($pdo, 409, 'Your character needs at least 1 HP to start a battle.');
    }

    $slimeIndex = isset($input['slime_index']) && is_numeric($input['slime_index']) ? (int) $input['slime_index'] : -1;
    $weakness = evolutionBiomeWeakness($biome);
    $potions = gameLoadPotions($pdo, (int) $player['character_id']);

    // Check Bestiary Mastery (+10% dmg if >= 3 kills)
    $killStmt = $pdo->prepare('SELECT COUNT(*) FROM battle_logs WHERE character_id = :cid AND monster_id = :mid AND result = "victory"');
    $killStmt->execute(['cid' => $player['character_id'], 'mid' => $monster['id']]);
    $speciesMastered = ((int) $killStmt->fetchColumn()) >= (!empty($monster['isBoss']) ? 1 : 3);

    $battle = [
        'character_id' => (int) $player['character_id'],
        'map_id' => $currentMapId,
        'is_rift' => $isRift,
        'rift_floor' => $riftFloor,
        'rift_modifier' => $riftModifier ? $riftModifier['name'] : null,
        'slime_index' => $slimeIndex,
        'spawn_slot' => isset($input['spawn_slot']) ? (string) $input['spawn_slot'] : '',
        'monster_id' => (int) $monster['id'],
        'monster_name' => $monster['name'],
        'monster_hp' => (int) $monster['hp'],
        'monster_max_hp' => (int) $monster['hp'],
        'monster_attack' => (int) $monster['attack'],
        'monster_defence' => (int) $monster['defence'],
        'monster_xp_reward' => (int) $monster['xpReward'],
        'monster_gold_reward' => (int) $monster['goldReward'],
        'monster_drop_item_id' => $monster['dropItemId'],
        'monster_drop_chance' => (int) $monster['dropChance'],
        'monster_ai_type' => $monster['aiType'] ?? 'patrol',
        'monster_is_boss' => !empty($monster['isBoss']),
        'monster_weakness' => $weakness,
        'species_mastered' => $speciesMastered,
        'enemy_intent' => ($riftModifier && $riftModifier['name'] === 'Titan Plating') ? 'guarding' : 'normal',
        'monster_statuses' => [], // ['burn' => turns, 'poison' => turns, 'bleed' => turns, 'chill' => turns, 'stun' => turns]
        'player_barrier' => 0,
        'player_fury_turns' => 0,
        'turn_count' => 0,
        'power_strike_cooldown' => 0,
    ];

    $headlineQuest = gameActiveHeadlineQuest($questChain);
    $pdo->commit();
    $_SESSION['active_battle'] = $battle;

    gameRespond(200, [
        'ok' => true,
        'isRift' => $isRift,
        'riftFloor' => $riftFloor,
        'riftModifier' => $riftModifier,
        'monsterId' => (int) $monster['id'],
        'slimeIndex' => ($currentMapId === 2 && (int) $monster['id'] === 1) ? $slimeIndex : null,
        'player' => gamePlayerState($player, $potions['quantity']),
        'playerBarrier' => 0,
        'playerFuryTurns' => 0,
        'monster' => [
            'name' => $battle['monster_name'],
            'hp' => (int) $battle['monster_hp'],
            'maxHp' => (int) $battle['monster_max_hp'],
            'aiType' => $battle['monster_ai_type'],
            'isBoss' => (bool) $battle['monster_is_boss'],
            'weakness' => $weakness,
            'mastered' => $speciesMastered,
            'intent' => $battle['enemy_intent'],
            'statuses' => (object) [],
        ],
        'powerStrikeCooldown' => 0,
        'quest' => $headlineQuest,
        'quests' => $questChain,
    ]);
}

function handleBattleTurn(PDO $pdo, array $player, array $mapsById, array $questChain, string $action, array $input): never
{
    $battle = $_SESSION['active_battle'] ?? null;
    if (
        !is_array($battle) ||
        (int) ($battle['character_id'] ?? 0) !== (int) $player['character_id'] ||
        (int) $player['current_map_id'] !== (int) ($battle['map_id'] ?? 0)
    ) {
        gameAbort($pdo, 409, 'There is no active battle.');
    }

    $cid = (int) $player['character_id'];
    $battleMonsterId = (int) $battle['monster_id'];
    $monsterName = (string) $battle['monster_name'];
    $aiType = (string) ($battle['monster_ai_type'] ?? 'patrol');
    $isBoss = !empty($battle['monster_is_boss']);
    $isRift = !empty($battle['is_rift']);
    $riftFloor = (int) ($battle['rift_floor'] ?? 0);
    $weakness = $battle['monster_weakness'] ?? null;
    $mastered = !empty($battle['species_mastered']);
    $enemyIntent = (string) ($battle['enemy_intent'] ?? 'normal');
    $statuses = is_array($battle['monster_statuses'] ?? null) ? $battle['monster_statuses'] : [];
    $playerBarrier = max(0, (int) ($battle['player_barrier'] ?? 0));
    $playerFuryTurns = max(0, (int) ($battle['player_fury_turns'] ?? 0));

    $powerStrikeCooldown = max(0, (int) ($battle['power_strike_cooldown'] ?? 0));
    $battle['power_strike_cooldown'] = $powerStrikeCooldown;
    if ($action === 'power_strike' && $powerStrikeCooldown > 0) {
        gameAbort($pdo, 409, 'Power Strike is still cooling down.');
    }

    if ($action === 'run') {
        if (!$isRift) {
            $pdo->prepare(
                'INSERT INTO battle_logs (character_id, monster_id, result, xp_gained, gold_gained)
                 VALUES (:character_id, :monster_id, "fled", 0, 0)'
            )->execute(['character_id' => $cid, 'monster_id' => $battleMonsterId]);
        }
        $potions = gameLoadPotions($pdo, $cid);
        $inventory = gameLoadInventory($pdo, $cid);
        $pdo->commit();
        unset($_SESSION['active_battle']);

        gameRespond(200, [
            'ok' => true,
            'result' => 'run',
            'message' => $isRift ? "Withdrew from Astral Rift Floor {$riftFloor}." : "You disengaged safely from {$monsterName}.",
            'player' => gamePlayerState($player, $potions['quantity']),
            'inventory' => $inventory,
            'quest' => gameActiveHeadlineQuest($questChain),
            'quests' => $questChain,
        ]);
    }

    $potions = gameLoadPotions($pdo, $cid, true);
    $playerTurnMessage = '';
    $damage = 0;
    $healingAmount = 0;
    $isCrit = false;
    $comboLabel = '';
    $playerDefending = ($action === 'defend');
    $currentMp = (int) $player['mp'];

    $effectivePlayerAtk = (int) round((int) $player['attack'] * ($playerFuryTurns > 0 ? 1.30 : 1.0) * ($mastered ? 1.10 : 1.0));
    if ($playerFuryTurns > 0) {
        $playerFuryTurns--;
    }

    if (in_array($action, ['attack', 'power_strike', 'cast_skill'], true)) {
        $baseHit = max(2, $effectivePlayerAtk - (int) $battle['monster_defence']);
        $attackElement = (string) ($player['weapon_element'] ?? 'none');
        $skillMultiplier = 1.0;
        $skillEffect = '';
        $bonusCrit = 0;

        if ($action === 'cast_skill') {
            $skillKey = (string) ($input['skill_key'] ?? '');
            $classDef = evolutionClasses()[$player['hero_class']] ?? evolutionClasses()['knight'];
            $matchedSkill = null;
            foreach ($classDef['skills'] as $sk) {
                if ($sk['key'] === $skillKey) {
                    $matchedSkill = $sk;
                    break;
                }
            }
            if (!$matchedSkill) {
                gameAbort($pdo, 400, 'That skill is not available to your Hero Class.');
            }
            if ($currentMp < (int) $matchedSkill['mpCost']) {
                gameAbort($pdo, 409, 'Not enough MP to cast ' . $matchedSkill['name'] . '!');
            }
            $currentMp -= (int) $matchedSkill['mpCost'];
            $spellMasteryMult = 1.0 + (((int) ($player['talents']['spellweaver'] ?? 0)) * 0.12);
            $skillMultiplier = (float) $matchedSkill['multiplier'] * $spellMasteryMult;
            $attackElement = (string) $matchedSkill['element'];
            $skillEffect = (string) $matchedSkill['effect'];
            $playerTurnMessage = "{$matchedSkill['name']}!";
        } elseif ($action === 'power_strike') {
            $skillMultiplier = ($enemyIntent === 'guarding') ? 1.95 : 1.65;
            $battle['power_strike_cooldown'] = 2;
            $playerTurnMessage = ($enemyIntent === 'guarding') ? 'Guard Shattered! Power Strike' : 'Power Strike';
            if ($enemyIntent === 'guarding') {
                $enemyIntent = 'normal';
            }
        } else {
            $skillMultiplier = ($enemyIntent === 'guarding') ? 0.55 : 1.0;
            $playerTurnMessage = ($enemyIntent === 'guarding') ? 'Blocked blow' : 'Strike';
        }

        // Elemental Weakness (+35%)
        $hitWeakness = ($weakness !== null && $attackElement !== 'none' && $attackElement === $weakness);
        if ($hitWeakness) {
            $skillMultiplier *= 1.35;
        }
        // Bleeding amplification (+18%)
        if (!empty($statuses['bleed'])) {
            $skillMultiplier *= 1.18;
        }

        // Elemental & Status Combo Reactions!
        if ($skillEffect === 'execute' && (!empty($statuses['bleed']) || !empty($statuses['poison']) || !empty($statuses['stun']))) {
            $isCrit = true;
            $skillMultiplier *= 1.35;
            $comboLabel = '🗡️ LETHAL EXECUTE!';
        } elseif ($attackElement === 'fire' && !empty($statuses['poison'])) {
            unset($statuses['poison']);
            $skillMultiplier *= 1.55;
            $comboLabel = '💥 TOXIC DETONATION!';
        } elseif (in_array($attackElement, ['frost', 'lightning'], true) && !empty($statuses['chill'])) {
            $statuses['stun'] = 1;
            $skillMultiplier *= 1.40;
            $comboLabel = '⚡ SHATTER SHOCK!';
        }

        if (!$isCrit) {
            $roll = random_int(1, 100);
            $isCrit = $roll <= ((int) $player['crit_chance'] + $bonusCrit);
        }
        $critMult = $isCrit ? 1.65 : 1.0;
        $damage = max(2, (int) round($baseHit * $skillMultiplier * $critMult));

        // Apply Skill Effects & Weapon Runestone Procs
        if ($skillEffect === 'stun') {
            $statuses['stun'] = 1;
            $enemyIntent = 'normal';
        } elseif ($skillEffect === 'barrier') {
            $gainB = 55 + ((int) $player['level'] * 3) + (((int) ($player['talents']['bulwark_poise'] ?? 0)) * 14);
            $playerBarrier += $gainB;
            $playerTurnMessage .= " (+{$gainB} Barrier)";
        } elseif ($skillEffect === 'bleed_poison') {
            $statuses['bleed'] = 3;
            $statuses['poison'] = 3;
        } elseif ($skillEffect === 'burn') {
            $statuses['burn'] = 3;
        } elseif ($skillEffect === 'chill_shock') {
            $statuses['chill'] = 3;
        } elseif ($skillEffect === 'poison_chill') {
            $statuses['poison'] = 3;
            $statuses['chill'] = 2;
        } elseif ($skillEffect === 'lifesteal') {
            $drain = max(6, (int) round($damage * 0.50));
            $player['hp'] = min((int) $player['max_hp'], (int) $player['hp'] + $drain);
            $healingAmount += $drain;
            $playerBarrier += 25;
        }

        // Equipped Weapon Runestone procs on basic/power attacks
        if ($action !== 'cast_skill' && $attackElement !== 'none') {
            if ($attackElement === 'fire' && random_int(1, 100) <= 38) $statuses['burn'] = max($statuses['burn'] ?? 0, 2);
            elseif ($attackElement === 'frost' && random_int(1, 100) <= 38) $statuses['chill'] = max($statuses['chill'] ?? 0, 2);
            elseif ($attackElement === 'poison' && random_int(1, 100) <= 42) $statuses['poison'] = max($statuses['poison'] ?? 0, 3);
            elseif ($attackElement === 'lightning' && random_int(1, 100) <= 25) { $statuses['stun'] = 1; $enemyIntent = 'normal'; }
            elseif ($attackElement === 'astral') $currentMp = min((int) $player['max_mp'], $currentMp + 6);
        }

        // Affix Lifesteal
        if ((int) $player['lifesteal_pct'] > 0) {
            $ls = max(1, (int) round($damage * ((int) $player['lifesteal_pct'] / 100)));
            $player['hp'] = min((int) $player['max_hp'], (int) $player['hp'] + $ls);
            $healingAmount += $ls;
        }

        $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $damage);
        $playerTurnMessage .= ($isCrit ? ' CRITICAL!' : '') . ($hitWeakness ? ' (Weakness!)' : '')
            . ($comboLabel !== '' ? " {$comboLabel}" : '') . " Dealt {$damage} damage!";
    } elseif ($playerDefending) {
        $poiseHeal = min(18, max(0, (int) $player['max_hp'] - (int) $player['hp']), max(4, (int) round($player['max_hp'] * 0.05)));
        if ($poiseHeal > 0) {
            $player['hp'] = (int) $player['hp'] + $poiseHeal;
            $healingAmount += $poiseHeal;
        }
        $currentMp = min((int) $player['max_mp'], $currentMp + 8);
        $playerBarrier += 15 + (((int) ($player['talents']['bulwark_poise'] ?? 0)) * 8);

        if ($enemyIntent === 'charging') {
            $counterDamage = max(3, (int) round(($effectivePlayerAtk - (int) ($battle['monster_defence'] * 0.4)) * 0.95));
            $damage += $counterDamage;
            $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $counterDamage);
            $playerTurnMessage = "Perfect Parry! Countered for {$counterDamage} damage (+8 MP, +Barrier)!";
        } else {
            $playerTurnMessage = 'Braced Guard (+Barrier, +8 MP' . ($poiseHeal > 0 ? ", +{$poiseHeal} HP" : '') . ')!';
        }
    } else {
        // use_potion in battle (supports Health Potions, Mana Vials, Tonic of Fury, Aegis Draught, Panacea!)
        $requestedPotionId = filter_var($input['item_id'] ?? null, FILTER_VALIDATE_INT);
        $inventoryRow = null;
        foreach ($potions['rows'] as $r) {
            if ($requestedPotionId && (int) $r['item_id'] === $requestedPotionId) {
                $inventoryRow = $r;
                break;
            }
        }
        if (!$inventoryRow) {
            $inventoryRow = $potions['rows'][0] ?? null;
        }

        if ($potions['quantity'] <= 0 || !$inventoryRow) {
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'result' => 'continue',
                'turnPassed' => false,
                'message' => 'You have no potions or elixirs left!',
                'player' => gamePlayerState($player, 0),
                'playerBarrier' => $playerBarrier,
                'playerFuryTurns' => $playerFuryTurns,
                'inventory' => gameLoadInventory($pdo, $cid),
                'damage' => 0,
                'monsterDamage' => 0,
                'healing' => 0,
                'powerStrikeCooldown' => $powerStrikeCooldown,
                'monster' => [
                    'name' => $monsterName,
                    'hp' => (int) $battle['monster_hp'],
                    'maxHp' => (int) $battle['monster_max_hp'],
                    'intent' => $enemyIntent,
                    'statuses' => (object) $statuses,
                ],
                'quest' => gameActiveHeadlineQuest($questChain),
                'quests' => $questChain,
            ]);
        }

        $wardenMult = ($player['hero_class'] === 'warden') ? 1.25 : 1.0;
        $hpGain = min((int) round((int) ($inventoryRow['hp_restore'] ?? 35) * $wardenMult), (int) $player['max_hp'] - (int) $player['hp']);
        $mpGain = min((int) round((int) ($inventoryRow['mp_restore'] ?? 0) * $wardenMult), (int) $player['max_mp'] - $currentMp);
        $buffType = (string) ($inventoryRow['buff_type'] ?? '');

        $pdo->prepare('UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id')
            ->execute(['quantity' => (int) $inventoryRow['quantity'] - 1, 'inventory_id' => $inventoryRow['id']]);

        $player['hp'] = (int) $player['hp'] + max(0, $hpGain);
        $currentMp += max(0, $mpGain);
        $healingAmount += max(0, $hpGain);

        $buffNote = '';
        if ($buffType === 'fury') {
            $playerFuryTurns = 3;
            $buffNote = ' (+30% Fury Attack for 3 turns!)';
        } elseif ($buffType === 'barrier') {
            $playerBarrier += 75;
            $buffNote = ' (+75 Shield Barrier!)';
        }

        $playerTurnMessage = "Drank {$inventoryRow['name']} (+{$hpGain} HP" . ($mpGain > 0 ? ", +{$mpGain} MP" : '') . "){$buffNote}!";
    }

    // Companion Familiar Combat Assist (every 2nd turn while monster is alive!)
    $nextTurnNum = max(0, (int) ($battle['turn_count'] ?? 0)) + 1;
    $activePet = (string) ($player['active_companion'] ?? 'wisp');
    if ((int) $battle['monster_hp'] > 0 && $nextTurnNum % 2 === 0) {
        if ($activePet === 'wolf') {
            $petDmg = max(3, (int) round($effectivePlayerAtk * 0.34));
            $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $petDmg);
            $damage += $petDmg;
            $statuses['chill'] = max($statuses['chill'] ?? 0, 2);
            $playerTurnMessage .= " 🐺 Frost Wolf bit for {$petDmg} & Chilled!";
        } elseif ($activePet === 'drake') {
            $petDmg = max(4, (int) round($effectivePlayerAtk * 0.42));
            $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $petDmg);
            $damage += $petDmg;
            $statuses['burn'] = max($statuses['burn'] ?? 0, 2);
            $playerTurnMessage .= " 🐉 Ember Hatchling scorched for {$petDmg} & Burned!";
        }
    }

    // Damage-Over-Time Status Ticks (Burn & Poison) on Monster
    if ((int) $battle['monster_hp'] > 0) {
        $dotDmg = 0;
        if (!empty($statuses['burn'])) {
            $bDmg = max(3, (int) round($effectivePlayerAtk * 0.25));
            $dotDmg += $bDmg;
            $statuses['burn']--;
            if ($statuses['burn'] <= 0) unset($statuses['burn']);
        }
        if (!empty($statuses['poison'])) {
            $pDmg = max(3, (int) round((int) $battle['monster_max_hp'] * 0.06));
            $dotDmg += $pDmg;
            $statuses['poison']--;
            if ($statuses['poison'] <= 0) unset($statuses['poison']);
        }
        if (!empty($statuses['bleed'])) {
            $statuses['bleed']--;
            if ($statuses['bleed'] <= 0) unset($statuses['bleed']);
        }
        if ($dotDmg > 0) {
            $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $dotDmg);
            $damage += $dotDmg;
            $playerTurnMessage .= " ({$dotDmg} Burn/Poison DoT!)";
        }
    }

    // Passive MP regeneration from Arcane Wellspring talent
    $mpRegen = 2 + (((int) ($player['talents']['arcane_well'] ?? 0)) * 3);
    $currentMp = min((int) $player['max_mp'], $currentMp + $mpRegen);
    $player['mp'] = $currentMp;

    // Check Monster Victory!
    if ((int) $battle['monster_hp'] === 0) {
        // Glow Wisp & Verdant Warden post-battle recovery!
        if ($activePet === 'wisp' || $player['hero_class'] === 'warden') {
            $postHp = (int) round((int) $player['max_hp'] * ($activePet === 'wisp' ? 0.08 : 0.10));
            $postMp = (int) round((int) $player['max_mp'] * 0.15);
            $player['hp'] = min((int) $player['max_hp'], (int) $player['hp'] + $postHp);
            $player['mp'] = min((int) $player['max_mp'], (int) $player['mp'] + $postMp);
        }

        $earnedXp = (int) round((int) $battle['monster_xp_reward'] * (1 + $player['xp_bonus_pct'] / 100));
        $earnedGold = (int) round((int) $battle['monster_gold_reward'] * (1 + $player['gold_bonus_pct'] / 100));
        $completedQuestTitles = [];
        $rewardItemNames = [];

        if (!$isRift) {
            foreach ($questChain as $q) {
                if ($q['status'] === 'active' && (int) $q['targetMonsterId'] === $battleMonsterId && $q['playerQuestId']) {
                    $newProg = min((int) $q['targetCount'], (int) $q['progress'] + 1);
                    $done = $newProg >= (int) $q['targetCount'];
                    $pdo->prepare('UPDATE player_quests SET progress = :p, status = :s WHERE id = :id')
                        ->execute(['p' => $newProg, 's' => $done ? 'completed' : 'active', 'id' => $q['playerQuestId']]);
                    if ($done) {
                        $earnedXp += (int) $q['xpReward'];
                        $earnedGold += (int) $q['goldReward'];
                        $completedQuestTitles[] = $q['title'];
                        if (!empty($q['rewardItemId'])) {
                            gameGrantInventoryItem($pdo, $cid, (int) $q['rewardItemId'], 1);
                            if (!empty($q['rewardItemName'])) {
                                $rewardItemNames[] = $q['rewardItemName'];
                            }
                        }
                    }
                }
            }
        } elseif ($riftFloor > (int) ($player['highest_rift_floor'] ?? 0)) {
            $pdo->prepare('UPDATE characters SET highest_rift_floor = :rf WHERE id = :cid')
                ->execute(['rf' => $riftFloor, 'cid' => $cid]);
        }

        $levelResult = gameAwardXpAndGold($pdo, $player, $earnedXp, $earnedGold);

        $dropItemName = null;
        $dropItemId = $battle['monster_drop_item_id'] ?? null;
        $dropChance = min(100, max(0, (int) ($battle['monster_drop_chance'] ?? 0)) + (int) $player['drop_bonus_pct']);
        if ($dropItemId && $dropChance > 0 && random_int(1, 100) <= $dropChance) {
            $dropItemStatement = $pdo->prepare('SELECT id, name FROM items WHERE id = :item_id LIMIT 1');
            $dropItemStatement->execute(['item_id' => $dropItemId]);
            $dropItem = $dropItemStatement->fetch();
            if ($dropItem) {
                gameGrantInventoryItem($pdo, $cid, (int) $dropItem['id'], 1);
                $dropItemName = $dropItem['name'];
            }
        }

        $pdo->prepare(
            'INSERT INTO battle_logs (character_id, monster_id, result, xp_gained, gold_gained)
             VALUES (:character_id, :monster_id, "victory", :xp_gained, :gold_gained)'
        )->execute([
            'character_id' => $cid,
            'monster_id' => $battleMonsterId,
            'xp_gained' => $earnedXp,
            'gold_gained' => $earnedGold,
        ]);

        $darkRuinsUnlocked = !empty($player['dark_ruins_unlocked']);
        if (!$isRift && ($battleMonsterId === 2 || in_array('Pembersihan Hutan', $completedQuestTitles, true))) {
            $pdo->prepare('UPDATE player_progress SET dark_ruins_unlocked = 1 WHERE character_id = :cid')
                ->execute(['cid' => $cid]);
            $darkRuinsUnlocked = true;
        }

        $ashenCitadelUnlocked = !empty($player['ashen_citadel_unlocked']);
        if (!$isRift && $battleMonsterId === 6) {
            $pdo->prepare('UPDATE player_progress SET ashen_citadel_unlocked = 1 WHERE character_id = :cid')
                ->execute(['cid' => $cid]);
            $ashenCitadelUnlocked = true;
        }

        $defeatedIdsNow = gameLoadDefeatedMonsterIds($pdo, $cid);
        $astralUnlocked = in_array(9, $defeatedIdsNow, true);

        $updatedQuestChain = gameLoadQuestChain($pdo, $cid);
        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $updatedPotions = gameLoadPotions($pdo, $cid);
        $updatedInventory = gameLoadInventory($pdo, $cid);
        $allMonsters = gameLoadAllMonsters($pdo);
        $meta = buildProgressionMeta($pdo, $updatedPlayer, $updatedInventory, $allMonsters, $mapsById);

        $isTrueEndingBoss = (!$isRift && $battleMonsterId === 40);
        $victoryStats = null;
        if ($isTrueEndingBoss) {
            $defeatedCount = $pdo->prepare('SELECT COUNT(*) FROM battle_logs WHERE character_id = :cid AND result = "victory"');
            $defeatedCount->execute(['cid' => $cid]);
            $victoryStats = [
                'level' => (int) $updatedPlayer['level'],
                'gold' => (int) $updatedPlayer['gold'],
                'monstersDefeated' => (int) $defeatedCount->fetchColumn(),
            ];
        }

        $pdo->commit();
        unset($_SESSION['active_battle']);

        $message = ($isRift ? "Astral Rift Floor {$riftFloor} Cleared! " : "Defeated {$monsterName}! ")
            . "+{$earnedXp} XP, +{$earnedGold} Gold.";
        foreach ($completedQuestTitles as $qt) {
            $message .= " Quest complete: {$qt}!";
        }
        if ($rewardItemNames) {
            $message .= ' Reward: ' . implode(', ', $rewardItemNames) . '.';
        }
        if ($dropItemName !== null) {
            $message .= " Loot: {$dropItemName}!";
        }
        if ($levelResult['leveledUp']) {
            $message .= ' LEVEL UP! Now Level ' . $levelResult['updatedLevel'] . ' (+1 Talent Point)!';
        }

        gameRespond(200, array_merge([
            'ok' => true,
            'result' => 'victory',
            'isRift' => $isRift,
            'riftFloor' => $riftFloor,
            'isCrit' => $isCrit,
            'comboLabel' => $comboLabel,
            'message' => $message,
            'player' => gamePlayerState($updatedPlayer, $updatedPotions['quantity']),
            'inventory' => $updatedInventory,
            'damage' => $damage,
            'monsterDamage' => 0,
            'healing' => $healingAmount,
            'powerStrikeCooldown' => 0,
            'leveled_up' => $levelResult['leveledUp'],
            'finalBoss' => $isTrueEndingBoss,
            'victoryStats' => $victoryStats,
            'darkRuinsUnlocked' => $darkRuinsUnlocked,
            'ashenCitadelUnlocked' => $ashenCitadelUnlocked,
            'astralUnlocked' => $astralUnlocked,
            'quest' => gameActiveHeadlineQuest($updatedQuestChain),
            'quests' => $updatedQuestChain,
        ], $meta));
    }

    if ($action !== 'power_strike') {
        $battle['power_strike_cooldown'] = max(0, (int) $battle['power_strike_cooldown'] - 1);
    }

    // Monster Turn: Check Stun & Chill!
    $battle['turn_count'] = $nextTurnNum;
    $monsterDamage = 0;
    $monsterActionMessage = '';

    if (!empty($statuses['stun'])) {
        unset($statuses['stun']);
        $monsterActionMessage = "⚡ {$monsterName} is Stunned and misses its turn!";
        $nextIntent = 'normal';
    } else {
        $hpRatio = (int) $battle['monster_hp'] / max(1, (int) $battle['monster_max_hp']);
        $enraged = ($isBoss || $aiType === 'stalker') && $hpRatio <= 0.35;

        $rawAttack = (int) $battle['monster_attack'];
        if ($enraged) $rawAttack = (int) round($rawAttack * 1.22);
        if (!empty($statuses['chill'])) {
            $rawAttack = (int) round($rawAttack * 0.78);
            $statuses['chill']--;
            if ($statuses['chill'] <= 0) unset($statuses['chill']);
        }

        $baseMonsterDamage = max(1, $rawAttack - (int) $player['defence']);

        if ($enemyIntent === 'charging') {
            if ($playerDefending) {
                $monsterDamage = max(1, (int) round($baseMonsterDamage * 0.32));
                $monsterActionMessage = "{$monsterName}'s heavy slam crashed into your guard for {$monsterDamage}!";
            } else {
                $monsterDamage = max(2, (int) round($baseMonsterDamage * 1.85));
                $monsterActionMessage = "{$monsterName} unleashed a charged strike for {$monsterDamage}!";
            }
            $nextIntent = 'normal';
        } else {
            $monsterDamage = $playerDefending
                ? max(1, (int) round($baseMonsterDamage * 0.38))
                : $baseMonsterDamage;
            $monsterActionMessage = "{$monsterName} attacked for {$monsterDamage}!" . ($enraged ? ' (Enraged!)' : '');

            if (($isBoss || $aiType === 'stalker') && $nextTurnNum % 3 === 2) {
                $nextIntent = 'charging';
                $monsterActionMessage .= " ⚡ Winding up heavy strike!";
            } elseif (($aiType === 'guardian' || $isBoss) && $nextTurnNum % 4 === 1) {
                $nextIntent = 'guarding';
                $monsterActionMessage .= " 🛡 Raised fortified guard!";
            } else {
                $nextIntent = 'normal';
            }
        }

        // Shield Barrier Absorption
        if ($playerBarrier > 0 && $monsterDamage > 0) {
            $absorbed = min($playerBarrier, $monsterDamage);
            $playerBarrier -= $absorbed;
            $monsterDamage -= $absorbed;
            $monsterActionMessage .= " (🛡 Barrier absorbed {$absorbed}!)";
        }

        // Thorns Affix Reflection
        if ((int) $player['thorns_pct'] > 0 && $monsterDamage > 0) {
            $thornDmg = max(1, (int) round($monsterDamage * ((int) $player['thorns_pct'] / 100)));
            $battle['monster_hp'] = max(1, (int) $battle['monster_hp'] - $thornDmg);
            $monsterActionMessage .= " ({$thornDmg} Thorns!)";
        }
    }

    $battle['enemy_intent'] = $nextIntent;
    $battle['monster_statuses'] = $statuses;
    $battle['player_barrier'] = $playerBarrier;
    $battle['player_fury_turns'] = $playerFuryTurns;
    $newPlayerHp = max(0, (int) $player['hp'] - $monsterDamage);

    if ($newPlayerHp === 0) {
        if (!$isRift) {
            $pdo->prepare(
                'INSERT INTO battle_logs (character_id, monster_id, result, xp_gained, gold_gained)
                 VALUES (:character_id, :monster_id, "defeat", 0, 0)'
            )->execute(['character_id' => $cid, 'monster_id' => $battleMonsterId]);

            $pdo->prepare('UPDATE player_progress SET current_map_id = 1, pos_x = 400, pos_y = 320 WHERE character_id = :cid')
                ->execute(['cid' => $cid]);
        }

        $pdo->prepare('UPDATE characters SET hp = 1, mp = :mp WHERE id = :cid')
            ->execute(['mp' => $currentMp, 'cid' => $cid]);

        $updatedPlayer = gameLoadPlayer($pdo, currentUserId());
        $updatedPotions = gameLoadPotions($pdo, $cid);
        $updatedInventory = gameLoadInventory($pdo, $cid);
        $respawnPayload = !$isRift
            ? buildMapTransitionPayload($pdo, $mapsById[1], 400, 320, $cid)
            : null;
        $pdo->commit();
        unset($_SESSION['active_battle']);

        gameRespond(200, [
            'ok' => true,
            'result' => 'defeat',
            'isRift' => $isRift,
            'message' => $playerTurnMessage . ' ' . $monsterActionMessage
                . ($isRift ? " Your Rift projection shattered on Floor {$riftFloor}." : ' You fell and awoke in Emerald Village with 1 HP.'),
            'player' => gamePlayerState($updatedPlayer, $updatedPotions['quantity']),
            'inventory' => $updatedInventory,
            'damage' => $damage,
            'monsterDamage' => $monsterDamage,
            'healing' => $healingAmount,
            'powerStrikeCooldown' => 0,
            'quest' => gameActiveHeadlineQuest($questChain),
            'quests' => $questChain,
            'map' => $respawnPayload,
        ]);
    }

    $pdo->prepare('UPDATE characters SET hp = :hp, mp = :mp WHERE id = :character_id')
        ->execute(['hp' => $newPlayerHp, 'mp' => $currentMp, 'character_id' => $cid]);

    $potionsAfterTurn = gameLoadPotions($pdo, $cid);
    $inventoryAfterTurn = gameLoadInventory($pdo, $cid);
    $playerAfterTurn = gameLoadPlayer($pdo, currentUserId());

    $pdo->commit();
    $_SESSION['active_battle'] = $battle;

    gameRespond(200, [
        'ok' => true,
        'result' => 'continue',
        'turnPassed' => true,
        'isCrit' => $isCrit,
        'comboLabel' => $comboLabel,
        'message' => $playerTurnMessage . ' ' . $monsterActionMessage,
        'player' => gamePlayerState($playerAfterTurn, $potionsAfterTurn['quantity']),
        'playerBarrier' => $playerBarrier,
        'playerFuryTurns' => $playerFuryTurns,
        'inventory' => $inventoryAfterTurn,
        'damage' => $damage,
        'monsterDamage' => $monsterDamage,
        'healing' => $healingAmount,
        'powerStrikeCooldown' => (int) $battle['power_strike_cooldown'],
        'monster' => [
            'name' => $monsterName,
            'hp' => (int) $battle['monster_hp'],
            'maxHp' => (int) $battle['monster_max_hp'],
            'intent' => $nextIntent,
            'statuses' => (object) $statuses,
        ],
        'quest' => gameActiveHeadlineQuest($questChain),
        'quests' => $questChain,
    ]);
}

try {
    $pdo->beginTransaction();
    $player = gameLoadPlayer($pdo, currentUserId(), true);
    if (!$player) {
        gameAbort($pdo, 404, 'No character progress was found.');
    }

    if (isset($_SESSION['active_battle']) && is_array($_SESSION['active_battle'])) {
        $ab = $_SESSION['active_battle'];
        if (
            (int) ($ab['character_id'] ?? 0) !== (int) $player['character_id'] ||
            ((empty($ab['is_rift'])) && (int) ($ab['map_id'] ?? 0) !== (int) $player['current_map_id']) ||
            (int) ($ab['monster_xp_reward'] ?? 0) <= 0
        ) {
            unset($_SESSION['active_battle']);
        }
    }

    $mapsById = gameLoadAllMaps($pdo);

    if ($action === 'save_position') {
        handleSavePosition($pdo, $player, $mapsById, $input);
    }
    if ($action === 'travel') {
        handleTravel($pdo, $player, $mapsById, $input);
    }
    if ($action === 'fast_travel') {
        handleFastTravel($pdo, $player, $mapsById, $input);
    }
    if ($action === 'rest_healer') {
        handleRestHealer($pdo, $player, $mapsById);
    }
    if (in_array($action, ['change_class', 'learn_talent', 'reset_talents', 'select_companion', 'select_title'], true)) {
        handleHeroEvolutionAction($pdo, $player, $action, $input);
    }
    if ($action === 'claim_world_event') {
        handleClaimWorldEvent($pdo, $player, $mapsById, $input);
    }
    if ($action === 'solve_puzzle') {
        handleSolvePuzzle($pdo, $player, $input);
    }
    if ($action === 'damage_trap') {
        handleDamageTrap($pdo, $player, $mapsById, $input);
    }
    if ($action === 'open_treasure') {
        handleOpenTreasure($pdo, $player, $input);
    }
    if (in_array($action, ['buy_item', 'upgrade_item', 'enchant_item', 'brew_alchemy', 'equip_item', 'use_inventory_item'], true)) {
        handleInventoryAction($pdo, $player, $mapsById, $action, $input);
    }

    $questChain = gameLoadQuestChain($pdo, (int) $player['character_id'], true);
    if (in_array($action, ['start_battle', 'start_rift_battle'], true)) {
        handleStartBattle($pdo, $player, $mapsById, $questChain, $action, $input);
    }

    handleBattleTurn($pdo, $player, $mapsById, $questChain, $action, $input);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Game action error: ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
    gameRespond(500, ['ok' => false, 'error' => 'The game action could not be completed. Please try again.']);
}
