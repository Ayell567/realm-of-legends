<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireLogin();

function gameRespond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function gameAbort(PDO $pdo, int $status, string $message): void
{
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    gameRespond($status, ['ok' => false, 'error' => $message]);
}

function gameLoadPlayer(PDO $pdo, int $userId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT c.id AS character_id, c.name, c.level, c.hp, c.max_hp, c.xp,
                   c.gold,
                   c.attack + COALESCE((
                       SELECT SUM(equipped_item.attack_bonus)
                       FROM inventory equipped
                       INNER JOIN items equipped_item ON equipped_item.id = equipped.item_id
                       WHERE equipped.character_id = c.id AND equipped.is_equipped = 1
                   ), 0) AS attack,
                   c.defence + COALESCE((
                       SELECT SUM(equipped_item.defence_bonus)
                       FROM inventory equipped
                       INNER JOIN items equipped_item ON equipped_item.id = equipped.item_id
                       WHERE equipped.character_id = c.id AND equipped.is_equipped = 1
                   ), 0) AS defence,
                   p.current_map_id
            FROM characters c
            INNER JOIN player_progress p ON p.character_id = c.id
            WHERE c.user_id = :user_id
            LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute(['user_id' => $userId]);
    $player = $statement->fetch();

    return $player ?: null;
}

function gameLoadQuest(PDO $pdo): ?array
{
    $statement = $pdo->prepare(
        'SELECT q.id AS quest_id, q.title, q.target_count, q.xp_reward AS quest_xp_reward,
                q.gold_reward AS quest_gold_reward, q.reward_item_id,
                m.id AS monster_id, m.name AS monster_name, m.hp AS monster_hp,
                m.attack AS monster_attack, m.defence AS monster_defence,
                m.xp_reward AS monster_xp_reward, m.gold_reward AS monster_gold_reward
         FROM quests q
         INNER JOIN monsters m ON m.id = q.target_monster_id
         WHERE q.title = :quest_title AND m.name = :monster_name AND m.map_id = :map_id
         LIMIT 1'
    );
    $statement->execute([
        'quest_title' => 'Pembersihan Hutan',
        'monster_name' => 'Forest Slime',
        'map_id' => 2,
    ]);
    $quest = $statement->fetch();

    return $quest ?: null;
}

function gameMapIdByName(PDO $pdo, string $mapName): ?int
{
    $statement = $pdo->prepare('SELECT id FROM maps WHERE name = :map_name LIMIT 1');
    $statement->execute(['map_name' => $mapName]);
    $mapId = $statement->fetchColumn();

    return $mapId === false ? null : (int) $mapId;
}

function gameLoadPlayerQuest(PDO $pdo, int $characterId, int $questId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT id, progress, status
            FROM player_quests
            WHERE character_id = :character_id AND quest_id = :quest_id
            ORDER BY id DESC
            LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'character_id' => $characterId,
        'quest_id' => $questId,
    ]);
    $playerQuest = $statement->fetch();

    if (!$playerQuest) {
        $insert = $pdo->prepare(
            'INSERT INTO player_quests (character_id, quest_id, progress, status)
             VALUES (:character_id, :quest_id, 0, :status)'
        );
        $insert->execute([
            'character_id' => $characterId,
            'quest_id' => $questId,
            'status' => 'active',
        ]);
        return [
            'id' => (int) $pdo->lastInsertId(),
            'progress' => 0,
            'status' => 'active',
        ];
    }

    return $playerQuest;
}

function gameLoadPotions(PDO $pdo, int $characterId, bool $forUpdate = false): array
{
    $itemStatement = $pdo->prepare('SELECT id FROM items WHERE name = :item_name LIMIT 1');
    $itemStatement->execute(['item_name' => 'Health Potion']);
    $itemId = $itemStatement->fetchColumn();

    if (!$itemId) {
        return ['item_id' => 0, 'quantity' => 0, 'rows' => []];
    }

    $sql = 'SELECT id, quantity
            FROM inventory
            WHERE character_id = :character_id AND item_id = :item_id
            ORDER BY id';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'character_id' => $characterId,
        'item_id' => $itemId,
    ]);
    $rows = $statement->fetchAll();
    $quantity = array_sum(array_map(
        static function (array $row): int {
            return max(0, (int) $row['quantity']);
        },
        $rows
    ));

    return [
        'item_id' => (int) $itemId,
        'quantity' => $quantity,
        'rows' => $rows,
    ];
}

function gameLoadInventory(PDO $pdo, int $characterId): array
{
    $statement = $pdo->prepare(
        'SELECT i.id, i.name, i.type, i.description, i.hp_restore,
                i.attack_bonus, i.defence_bonus, i.price,
                SUM(inv.quantity) AS quantity, MAX(inv.is_equipped) AS is_equipped
         FROM inventory inv
         INNER JOIN items i ON i.id = inv.item_id
         WHERE inv.character_id = :character_id
         GROUP BY i.id, i.name, i.type, i.description, i.hp_restore,
                  i.attack_bonus, i.defence_bonus, i.price
         HAVING SUM(inv.quantity) > 0
         ORDER BY i.id'
    );
    $statement->execute(['character_id' => $characterId]);

    return array_map(
        static function (array $item): array {
            return [
                'id' => (int) $item['id'],
                'name' => $item['name'],
                'type' => $item['type'],
                'description' => $item['description'],
                'hpRestore' => (int) $item['hp_restore'],
                'attackBonus' => (int) $item['attack_bonus'],
                'defenceBonus' => (int) $item['defence_bonus'],
                'price' => (int) $item['price'],
                'quantity' => (int) $item['quantity'],
                'isEquipped' => (bool) $item['is_equipped'],
            ];
        },
        $statement->fetchAll()
    );
}

function gamePlayerState(array $player, int $potionCount): array
{
    return [
        'name' => $player['name'],
        'level' => (int) $player['level'],
        'hp' => (int) $player['hp'],
        'maxHp' => (int) $player['max_hp'],
        'attack' => (int) $player['attack'],
        'defence' => (int) $player['defence'],
        'xp' => (int) $player['xp'],
        'gold' => (int) $player['gold'],
        'potions' => $potionCount,
    ];
}

function gamePlayerQuestState(array $playerQuest, array $quest): array
{
    return [
        'progress' => min((int) $playerQuest['progress'], (int) $quest['target_count']),
        'targetCount' => (int) $quest['target_count'],
        'status' => $playerQuest['status'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gameRespond(405, ['ok' => false, 'error' => 'Use POST for game actions.']);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    gameRespond(400, ['ok' => false, 'error' => 'Invalid game request.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? '');
if (
    !isset($_SESSION['game_csrf_token']) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION['game_csrf_token'], $csrfToken)
) {
    gameRespond(403, ['ok' => false, 'error' => 'Your game session expired. Reload the page and try again.']);
}

$action = $input['action'] ?? '';
if (!in_array(
    $action,
    [
        'travel', 'save_position', 'open_treasure', 'start_battle', 'attack',
        'power_strike', 'use_potion', 'run',
        'buy_item', 'equip_item', 'use_inventory_item',
    ],
    true
)) {
    gameRespond(400, ['ok' => false, 'error' => 'Unknown game action.']);
}

try {
    $pdo->beginTransaction();
    $player = gameLoadPlayer($pdo, (int) $_SESSION['user_id'], true);
    if (!$player) {
        gameAbort($pdo, 404, 'No character progress was found.');
    }

    if ($action === 'save_position') {
        $mapId = filter_var($input['map_id'] ?? null, FILTER_VALIDATE_INT);
        $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : NAN;
        $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : NAN;
        if (
            $mapId === false ||
            $mapId !== (int) $player['current_map_id'] ||
            !is_finite($x) ||
            !is_finite($y)
        ) {
            gameAbort($pdo, 409, 'The saved location is invalid or has changed. Reload the game and try again.');
        }

        $mapStatement = $pdo->prepare('SELECT width, height FROM maps WHERE id = :map_id LIMIT 1');
        $mapStatement->execute(['map_id' => $mapId]);
        $map = $mapStatement->fetch();
        if (!$map) {
            gameAbort($pdo, 404, 'The current map could not be found.');
        }

        $maxX = min(800, (int) $map['width']) - 10;
        $maxY = min(600, (int) $map['height']) - 10;
        $x = (int) round($x);
        $y = (int) round($y);
        if ($x < 10 || $x > $maxX || $y < 10 || $y > $maxY) {
            gameAbort($pdo, 400, 'The saved position is outside the map boundaries.');
        }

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

    if ($action === 'travel') {
        if (!empty($_SESSION['active_battle'])) {
            gameAbort($pdo, 409, 'Finish or leave the current battle before travelling.');
        }

        $targetMapId = filter_var($input['target_map_id'] ?? null, FILTER_VALIDATE_INT);
        $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
        $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
        $currentMapId = (int) $player['current_map_id'];
        $villageMapId = gameMapIdByName($pdo, 'Emerald Village');
        $forestMapId = gameMapIdByName($pdo, 'Shadow Forest');
        $ruinsMapId = gameMapIdByName($pdo, 'Dark Ruins');
        if ($villageMapId === null || $forestMapId === null || $ruinsMapId === null) {
            gameAbort($pdo, 500, 'Map data is missing. Import database/phase9.sql, then reload the game.');
        }

        $validExit = (
            $currentMapId === $villageMapId &&
            $targetMapId === $forestMapId &&
            $x >= 748 &&
            $y >= 260 &&
            $y <= 340
        ) || (
            $currentMapId === $forestMapId &&
            $targetMapId === $villageMapId &&
            $x <= 52 &&
            $y >= 260 &&
            $y <= 340
        ) || (
            $currentMapId === $forestMapId &&
            $targetMapId === $ruinsMapId &&
            $x >= 292 &&
            $x <= 368 &&
            $y >= 548
        ) || (
            $currentMapId === $ruinsMapId &&
            $targetMapId === $forestMapId &&
            $x >= 365 &&
            $x <= 435 &&
            $y <= 52
        );

        if (!$validExit) {
            gameAbort($pdo, 400, 'Move to the marked exit to travel between maps.');
        }

        if ($targetMapId === $villageMapId) {
            $spawnX = 730;
            $spawnY = 300;
        } elseif ($targetMapId === $forestMapId && $currentMapId === $villageMapId) {
            $spawnX = 70;
            $spawnY = 300;
        } elseif ($targetMapId === $forestMapId) {
            $spawnX = 330;
            $spawnY = 535;
        } else {
            $spawnX = 400;
            $spawnY = 540;
        }
        $update = $pdo->prepare(
            'UPDATE player_progress
             SET current_map_id = :target_map_id, pos_x = :spawn_x, pos_y = :spawn_y
             WHERE character_id = :character_id AND current_map_id = :current_map_id'
        );
        $update->execute([
            'target_map_id' => $targetMapId,
            'spawn_x' => $spawnX,
            'spawn_y' => $spawnY,
            'character_id' => $player['character_id'],
            'current_map_id' => $currentMapId,
        ]);

        if ($update->rowCount() !== 1) {
            gameAbort($pdo, 409, 'The map changed. Reload and try again.');
        }

        $mapStatement = $pdo->prepare('SELECT name FROM maps WHERE id = :map_id LIMIT 1');
        $mapStatement->execute(['map_id' => $targetMapId]);
        $mapName = $mapStatement->fetchColumn();
        if (!$mapName) {
            gameAbort($pdo, 404, 'The destination map was not found.');
        }

        $pdo->commit();
        gameRespond(200, [
            'ok' => true,
            'map' => [
                'id' => (int) $targetMapId,
                'name' => $mapName,
                'x' => $spawnX,
                'y' => $spawnY,
            ],
        ]);
    }

    if ($action === 'open_treasure') {
        if (!empty($_SESSION['active_battle'])) {
            gameAbort($pdo, 409, 'Finish the current battle before opening the Treasure Chest.');
        }
        $ruinsMapId = gameMapIdByName($pdo, 'Dark Ruins');
        if ($ruinsMapId === null) {
            gameAbort($pdo, 500, 'The Dark Ruins map is missing. Import database/phase9.sql, then reload the game.');
        }
        if ((int) $player['current_map_id'] !== $ruinsMapId) {
            gameAbort($pdo, 403, 'The treasure chest can only be opened in Dark Ruins.');
        }

        $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
        $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
        if (hypot($x - 75, $y - 520) > 64) {
            gameAbort($pdo, 400, 'Move closer to the Treasure Chest first.');
        }

        $openedCheck = $pdo->prepare(
            'SELECT id FROM player_treasures
             WHERE character_id = :character_id AND treasure_key = :treasure_key
             LIMIT 1'
        );
        $openedCheck->execute([
            'character_id' => $player['character_id'],
            'treasure_key' => 'dark_ruins_chest',
        ]);
        if ($openedCheck->fetchColumn()) {
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'alreadyOpened' => true,
                'message' => 'The Treasure Chest has already been opened.',
            ]);
        }

        $potionItem = $pdo->prepare(
            'SELECT id FROM items WHERE name = :item_name AND type = :item_type LIMIT 1'
        );
        $potionItem->execute([
            'item_name' => 'Health Potion',
            'item_type' => 'potion',
        ]);
        $potionItemId = $potionItem->fetchColumn();
        if (!$potionItemId) {
            gameAbort($pdo, 500, 'Health Potion item data is missing.');
        }

        $claim = $pdo->prepare(
            'INSERT INTO player_treasures (character_id, treasure_key)
             VALUES (:character_id, :treasure_key)'
        );
        $claim->execute([
            'character_id' => $player['character_id'],
            'treasure_key' => 'dark_ruins_chest',
        ]);

        $ownedPotion = $pdo->prepare(
            'SELECT id, quantity FROM inventory
             WHERE character_id = :character_id AND item_id = :item_id
             ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $ownedPotion->execute([
            'character_id' => $player['character_id'],
            'item_id' => $potionItemId,
        ]);
        $potionRow = $ownedPotion->fetch();
        if ($potionRow) {
            $addPotions = $pdo->prepare(
                'UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id'
            );
            $addPotions->execute([
                'quantity' => (int) $potionRow['quantity'] + 2,
                'inventory_id' => $potionRow['id'],
            ]);
        } else {
            $addPotions = $pdo->prepare(
                'INSERT INTO inventory (character_id, item_id, quantity, is_equipped)
                 VALUES (:character_id, :item_id, 2, 0)'
            );
            $addPotions->execute([
                'character_id' => $player['character_id'],
                'item_id' => $potionItemId,
            ]);
        }

        $addGold = $pdo->prepare('UPDATE characters SET gold = gold + :gold WHERE id = :character_id');
        $addGold->execute([
            'gold' => 50,
            'character_id' => $player['character_id'],
        ]);
        $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
        $potions = gameLoadPotions($pdo, (int) $player['character_id']);
        $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
        $pdo->commit();
        gameRespond(200, [
            'ok' => true,
            'alreadyOpened' => false,
            'message' => 'Treasure claimed: +50 Gold and +2 Health Potions.',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    if (in_array($action, ['buy_item', 'equip_item', 'use_inventory_item'], true)) {
        if (!empty($_SESSION['active_battle'])) {
            gameAbort($pdo, 409, 'Finish the current battle before changing your inventory.');
        }

        $itemId = filter_var($input['item_id'] ?? null, FILTER_VALIDATE_INT);
        if ($itemId === false || $itemId < 1) {
            gameAbort($pdo, 400, 'Choose a valid item.');
        }

        if ($action === 'buy_item') {
            if ((int) $player['current_map_id'] !== 1) {
                gameAbort($pdo, 403, 'The Village Merchant only sells goods in Emerald Village.');
            }

            $itemStatement = $pdo->prepare(
                'SELECT id, name, type, price FROM items
                 WHERE id = :item_id AND type IN (:potion_type, :weapon_type, :shield_type)
                 LIMIT 1'
            );
            $itemStatement->execute([
                'item_id' => $itemId,
                'potion_type' => 'potion',
                'weapon_type' => 'weapon',
                'shield_type' => 'shield',
            ]);
            $item = $itemStatement->fetch();
            if (!$item || !in_array($item['name'], ['Health Potion', 'Wooden Sword', 'Wooden Shield'], true)) {
                gameAbort($pdo, 404, 'That item is not available from this merchant.');
            }

            $price = max(0, (int) $item['price']);
            if ((int) $player['gold'] < $price) {
                gameAbort($pdo, 409, 'You do not have enough Gold for that item.');
            }

            $deductGold = $pdo->prepare(
                'UPDATE characters
                 SET gold = gold - :price
                 WHERE id = :character_id AND gold >= :minimum_gold'
            );
            $deductGold->execute([
                'price' => $price,
                'character_id' => $player['character_id'],
                'minimum_gold' => $price,
            ]);
            if ($deductGold->rowCount() !== 1) {
                gameAbort($pdo, 409, 'Your Gold changed. Please try the purchase again.');
            }

            $inventoryStatement = $pdo->prepare(
                'SELECT id, quantity FROM inventory
                 WHERE character_id = :character_id AND item_id = :item_id
                 ORDER BY id LIMIT 1 FOR UPDATE'
            );
            $inventoryStatement->execute([
                'character_id' => $player['character_id'],
                'item_id' => $item['id'],
            ]);
            $ownedItem = $inventoryStatement->fetch();

            if ($ownedItem) {
                $updateInventory = $pdo->prepare(
                    'UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id'
                );
                $updateInventory->execute([
                    'quantity' => (int) $ownedItem['quantity'] + 1,
                    'inventory_id' => $ownedItem['id'],
                ]);
            } else {
                $insertInventory = $pdo->prepare(
                    'INSERT INTO inventory (character_id, item_id, quantity, is_equipped)
                     VALUES (:character_id, :item_id, 1, 0)'
                );
                $insertInventory->execute([
                    'character_id' => $player['character_id'],
                    'item_id' => $item['id'],
                ]);
            }

            $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
            $potions = gameLoadPotions($pdo, (int) $player['character_id']);
            $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'message' => 'Purchased ' . $item['name'] . '.',
                'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
                'inventory' => $inventory,
            ]);
        }

        $itemStatement = $pdo->prepare(
            'SELECT id, name, type, hp_restore FROM items WHERE id = :item_id LIMIT 1'
        );
        $itemStatement->execute(['item_id' => $itemId]);
        $item = $itemStatement->fetch();
        if (!$item) {
            gameAbort($pdo, 404, 'That item could not be found.');
        }

        if ($action === 'equip_item') {
            $equip = filter_var($input['equip'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($equip === null || !in_array($item['type'], ['weapon', 'shield'], true)) {
                gameAbort($pdo, 400, 'Only a weapon or shield can be equipped.');
            }

            $ownedStatement = $pdo->prepare(
                'SELECT id FROM inventory
                 WHERE character_id = :character_id AND item_id = :item_id AND quantity > 0
                 ORDER BY id LIMIT 1 FOR UPDATE'
            );
            $ownedStatement->execute([
                'character_id' => $player['character_id'],
                'item_id' => $itemId,
            ]);
            $ownedInventory = $ownedStatement->fetch();
            if (!$ownedInventory) {
                gameAbort($pdo, 409, 'You do not own that equipment.');
            }

            if ($equip) {
                $unequipType = $pdo->prepare(
                    'UPDATE inventory owned
                     INNER JOIN items owned_item ON owned_item.id = owned.item_id
                     SET owned.is_equipped = 0
                     WHERE owned.character_id = :character_id
                       AND owned.is_equipped = 1
                       AND owned_item.type = :item_type'
                );
                $unequipType->execute([
                    'character_id' => $player['character_id'],
                    'item_type' => $item['type'],
                ]);
                $setEquipped = $pdo->prepare(
                    'UPDATE inventory SET is_equipped = 1
                     WHERE id = :inventory_id AND quantity > 0'
                );
                $setEquipped->execute(['inventory_id' => $ownedInventory['id']]);
            } else {
                $setEquipped = $pdo->prepare(
                    'UPDATE inventory SET is_equipped = 0
                     WHERE character_id = :character_id AND item_id = :item_id'
                );
                $setEquipped->execute([
                    'character_id' => $player['character_id'],
                    'item_id' => $itemId,
                ]);
            }

            $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
            $potions = gameLoadPotions($pdo, (int) $player['character_id']);
            $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'message' => $equip ? 'Equipped ' . $item['name'] . '.' : 'Unequipped ' . $item['name'] . '.',
                'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
                'inventory' => $inventory,
            ]);
        }

        if ($item['type'] !== 'potion' || $item['name'] !== 'Health Potion') {
            gameAbort($pdo, 400, 'That item cannot be used here.');
        }
        if ((int) $player['hp'] >= (int) $player['max_hp']) {
            gameAbort($pdo, 409, 'Your health is already full.');
        }

        $potionRows = $pdo->prepare(
            'SELECT id, quantity FROM inventory
             WHERE character_id = :character_id AND item_id = :item_id AND quantity > 0
             ORDER BY id FOR UPDATE'
        );
        $potionRows->execute([
            'character_id' => $player['character_id'],
            'item_id' => $itemId,
        ]);
        $potionRow = $potionRows->fetch();
        if (!$potionRow) {
            gameAbort($pdo, 409, 'You do not have a Health Potion.');
        }

        $healAmount = min((int) $item['hp_restore'], (int) $player['max_hp'] - (int) $player['hp']);
        $consumePotion = $pdo->prepare(
            'UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id'
        );
        $consumePotion->execute([
            'quantity' => (int) $potionRow['quantity'] - 1,
            'inventory_id' => $potionRow['id'],
        ]);
        $heal = $pdo->prepare('UPDATE characters SET hp = :hp WHERE id = :character_id');
        $heal->execute([
            'hp' => (int) $player['hp'] + $healAmount,
            'character_id' => $player['character_id'],
        ]);

        $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
        $potions = gameLoadPotions($pdo, (int) $player['character_id']);
        $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
        $pdo->commit();
        gameRespond(200, [
            'ok' => true,
            'message' => 'Used a Health Potion and restored ' . $healAmount . ' HP.',
            'player' => gamePlayerState($updatedPlayer, $potions['quantity']),
            'inventory' => $inventory,
        ]);
    }

    $quest = gameLoadQuest($pdo);
    if (!$quest) {
        gameAbort($pdo, 500, 'The Forest Slime quest data is missing.');
    }
    $playerQuest = gameLoadPlayerQuest(
        $pdo,
        (int) $player['character_id'],
        (int) $quest['quest_id'],
        true
    );
    if (!$playerQuest) {
        gameAbort($pdo, 500, 'Quest progress could not be loaded.');
    }

    if ($action === 'start_battle') {
        $ruinsMapId = gameMapIdByName($pdo, 'Dark Ruins');
        if (
            (int) $player['current_map_id'] !== 2 &&
            ($ruinsMapId === null || (int) $player['current_map_id'] !== $ruinsMapId)
        ) {
            gameAbort($pdo, 409, 'There are no monsters to fight in this location.');
        }

        $monsterId = filter_var($input['monster_id'] ?? $quest['monster_id'], FILTER_VALIDATE_INT);
        if ($monsterId === false) {
            gameAbort($pdo, 400, 'Invalid monster encounter.');
        }

        $monsterStatement = $pdo->prepare(
            'SELECT id, name, hp, attack, defence, xp_reward, gold_reward
             FROM monsters WHERE id = :monster_id AND map_id = :map_id LIMIT 1'
        );
        $monsterStatement->execute([
            'monster_id' => $monsterId,
            'map_id' => $player['current_map_id'],
        ]);
        $monster = $monsterStatement->fetch();
        if (!$monster) {
            gameAbort($pdo, 404, 'That monster is not available in this location.');
        }

        $isSlime = (int) $player['current_map_id'] === 2
            && (int) $monster['id'] === (int) $quest['monster_id'];
        $isGoblin = (int) $player['current_map_id'] === 2
            && $monster['name'] === 'Wild Goblin';
        $isShadowKnight = $ruinsMapId !== null
            && (int) $player['current_map_id'] === $ruinsMapId
            && $monster['name'] === 'Shadow Knight';
        if (!$isSlime && !$isGoblin && !$isShadowKnight) {
            gameAbort($pdo, 404, 'That monster is not available in this location.');
        }

        if ($isSlime) {
            if (
                $playerQuest['status'] !== 'active' ||
                (int) $playerQuest['progress'] >= (int) $quest['target_count']
            ) {
                gameAbort($pdo, 409, 'The Forest Slime quest is already complete.');
            }

            $slimeIndex = filter_var($input['slime_index'] ?? null, FILTER_VALIDATE_INT);
            if (
                $slimeIndex === false ||
                $slimeIndex < (int) $playerQuest['progress'] ||
                $slimeIndex >= (int) $quest['target_count']
            ) {
                gameAbort($pdo, 400, 'Invalid Forest Slime encounter.');
            }
        } else {
            $slimeIndex = -1;
            $victoryCheck = $pdo->prepare(
                'SELECT 1 FROM battle_logs
                 WHERE character_id = :character_id AND monster_id = :monster_id AND result = :result
                 LIMIT 1'
            );
            $victoryCheck->execute([
                'character_id' => $player['character_id'],
                'monster_id' => $monster['id'],
                'result' => 'victory',
            ]);
            if ($victoryCheck->fetch()) {
                gameAbort($pdo, 409, 'The ' . $monster['name'] . ' has already been defeated.');
            }
            if ($isShadowKnight) {
                $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
                $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
                if (hypot($x - 400, $y - 290) > 58) {
                    gameAbort($pdo, 400, 'Move closer to the Shadow Knight to challenge it.');
                }
            }
        }

        $activeBattle = $_SESSION['active_battle'] ?? null;
        if (is_array($activeBattle)) {
            if (
                (int) ($activeBattle['character_id'] ?? 0) !== (int) $player['character_id'] ||
                (int) ($activeBattle['monster_id'] ?? $quest['monster_id']) !== (int) $monster['id'] ||
                (int) ($activeBattle['slime_index'] ?? -1) !== $slimeIndex
            ) {
                gameAbort($pdo, 409, 'Another battle is already in progress.');
            }
            $monsterHp = (int) $activeBattle['monster_hp'];
        } else {
            if ((int) $player['hp'] <= 0) {
                gameAbort($pdo, 409, 'Your character needs at least 1 HP to start a battle.');
            }
            $monsterHp = (int) $monster['hp'];
        }

        $potions = gameLoadPotions($pdo, (int) $player['character_id']);
        $battle = $activeBattle ?: [
            'character_id' => (int) $player['character_id'],
            'map_id' => (int) $player['current_map_id'],
            'slime_index' => $slimeIndex,
            'monster_id' => (int) $monster['id'],
            'monster_name' => $monster['name'],
            'monster_hp' => $monsterHp,
            'monster_max_hp' => (int) $monster['hp'],
            'monster_attack' => (int) $monster['attack'],
            'monster_defence' => (int) $monster['defence'],
            'monster_xp_reward' => (int) $monster['xp_reward'],
            'monster_gold_reward' => (int) $monster['gold_reward'],
            'power_strike_cooldown' => 0,
        ];
        $battle['power_strike_cooldown'] = max(0, (int) ($battle['power_strike_cooldown'] ?? 0));

        $pdo->commit();
        $_SESSION['active_battle'] = $battle;
        gameRespond(200, [
            'ok' => true,
            'monsterId' => (int) $monster['id'],
            'slimeIndex' => $isSlime ? $slimeIndex : null,
            'player' => gamePlayerState($player, $potions['quantity']),
            'monster' => [
                'name' => $battle['monster_name'],
                'hp' => $monsterHp,
                'maxHp' => (int) $battle['monster_max_hp'],
            ],
            'powerStrikeCooldown' => $battle['power_strike_cooldown'],
            'quest' => $isSlime ? gamePlayerQuestState($playerQuest, $quest) : null,
        ]);
    }

    $battle = $_SESSION['active_battle'] ?? null;
    $ruinsMapId = gameMapIdByName($pdo, 'Dark Ruins');
    if (
        !is_array($battle) ||
        (int) ($battle['character_id'] ?? 0) !== (int) $player['character_id'] ||
        (int) $player['current_map_id'] !== (int) ($battle['map_id'] ?? 2)
    ) {
        gameAbort($pdo, 409, 'There is no active battle.');
    }
    $battleMonsterId = (int) ($battle['monster_id'] ?? $quest['monster_id']);
    $battleMapId = (int) ($battle['map_id'] ?? 2);
    $isSlimeBattle = $battleMapId === 2 && $battleMonsterId === (int) $quest['monster_id'];
    $isGoblinBattle = $battleMapId === 2 && ($battle['monster_name'] ?? '') === 'Wild Goblin';
    $isShadowKnightBattle = $ruinsMapId !== null &&
        $battleMapId === $ruinsMapId &&
        ($battle['monster_name'] ?? '') === 'Shadow Knight';
    if (!$isSlimeBattle && !$isGoblinBattle && !$isShadowKnightBattle) {
        gameAbort($pdo, 409, 'The active battle is invalid.');
    }
    $powerStrikeCooldown = max(0, (int) ($battle['power_strike_cooldown'] ?? 0));
    $battle['power_strike_cooldown'] = $powerStrikeCooldown;
    if ($action === 'power_strike' && $powerStrikeCooldown > 0) {
        gameAbort($pdo, 409, 'Power Strike is still cooling down.');
    }

    if ($action === 'run') {
        $logFled = $pdo->prepare(
            'INSERT INTO battle_logs (character_id, monster_id, result, xp_gained, gold_gained)
             VALUES (:character_id, :monster_id, :result, 0, 0)'
        );
        $logFled->execute([
            'character_id' => $player['character_id'],
            'monster_id' => $battleMonsterId,
            'result' => 'fled',
        ]);
        $potions = gameLoadPotions($pdo, (int) $player['character_id']);
        $inventory = gameLoadInventory($pdo, (int) $player['character_id']);
        $pdo->commit();
        unset($_SESSION['active_battle']);
        gameRespond(200, [
            'ok' => true,
            'result' => 'run',
            'message' => 'You escaped safely. ' . $battle['monster_name'] . ' remains nearby.',
            'player' => gamePlayerState($player, $potions['quantity']),
            'inventory' => $inventory,
            'quest' => gamePlayerQuestState($playerQuest, $quest),
        ]);
    }

    $potions = gameLoadPotions($pdo, (int) $player['character_id'], true);
    $playerTurnMessage = '';
    $damage = 0;
    $monsterDamage = 0;
    $healingAmount = 0;

    if (in_array($action, ['attack', 'power_strike'], true)) {
        $normalDamage = max(1, (int) $player['attack'] - (int) $battle['monster_defence']);
        $damage = $action === 'power_strike'
            ? max(1, (int) round($normalDamage * 1.6))
            : $normalDamage;
        if ($action === 'power_strike') {
            $battle['power_strike_cooldown'] = 2;
        }
        $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $damage);

        if ((int) $battle['monster_hp'] === 0) {
            $currentProgress = (int) $playerQuest['progress'];
            if (
                $isSlimeBattle &&
                ($playerQuest['status'] !== 'active' || $currentProgress >= (int) $quest['target_count'])
            ) {
                gameAbort($pdo, 409, 'This quest no longer has an active slime encounter.');
            }

            $newProgress = $isSlimeBattle
                ? min((int) $quest['target_count'], $currentProgress + 1)
                : $currentProgress;
            $questCompleted = $isSlimeBattle && $newProgress >= (int) $quest['target_count'];
            $newStatus = $questCompleted ? 'completed' : $playerQuest['status'];
            $earnedXp = (int) $battle['monster_xp_reward']
                + ($questCompleted ? (int) $quest['quest_xp_reward'] : 0);
            $earnedGold = (int) $battle['monster_gold_reward']
                + ($questCompleted ? (int) $quest['quest_gold_reward'] : 0);

            if ($isSlimeBattle) {
                $questUpdate = $pdo->prepare(
                    'UPDATE player_quests
                     SET progress = :new_progress, status = :new_status
                     WHERE id = :player_quest_id AND progress = :old_progress AND status = :old_status'
                );
                $questUpdate->execute([
                    'new_progress' => $newProgress,
                    'new_status' => $newStatus,
                    'player_quest_id' => $playerQuest['id'],
                    'old_progress' => $currentProgress,
                    'old_status' => $playerQuest['status'],
                ]);
                if ($questUpdate->rowCount() !== 1) {
                    gameAbort($pdo, 409, 'Quest progress changed. Reload the game and try again.');
                }
            }

            $updatedXp = (int) $player['xp'] + $earnedXp;
            $updatedLevel = (int) $player['level'];
            $levelsGained = 0;
            while ($updatedXp >= $updatedLevel * 100) {
                $updatedLevel++;
                $levelsGained++;
            }
            $leveledUp = $levelsGained > 0;
            $updatedMaxHp = (int) $player['max_hp'] + ($levelsGained * 15);

            $rewardUpdate = $pdo->prepare(
                'UPDATE characters
                 SET xp = :updated_xp,
                     gold = gold + :gold_reward,
                     level = :updated_level,
                     max_hp = :updated_max_hp,
                     attack = attack + :attack_increase,
                     defence = defence + :defence_increase,
                     hp = :updated_hp
                 WHERE id = :character_id'
            );
            $rewardUpdate->execute([
                'updated_xp' => $updatedXp,
                'gold_reward' => $earnedGold,
                'updated_level' => $updatedLevel,
                'updated_max_hp' => $updatedMaxHp,
                'attack_increase' => $levelsGained * 3,
                'defence_increase' => $levelsGained * 2,
                'updated_hp' => $leveledUp ? $updatedMaxHp : (int) $player['hp'],
                'character_id' => $player['character_id'],
            ]);

            $rewardItemName = null;
            if ($questCompleted && !empty($quest['reward_item_id'])) {
                $rewardItemStatement = $pdo->prepare(
                    'SELECT id, name FROM items WHERE id = :item_id LIMIT 1'
                );
                $rewardItemStatement->execute(['item_id' => $quest['reward_item_id']]);
                $rewardItem = $rewardItemStatement->fetch();

                if ($rewardItem) {
                    $rewardInventoryStatement = $pdo->prepare(
                        'SELECT id, quantity FROM inventory
                         WHERE character_id = :character_id AND item_id = :item_id
                         ORDER BY id
                         LIMIT 1
                         FOR UPDATE'
                    );
                    $rewardInventoryStatement->execute([
                        'character_id' => $player['character_id'],
                        'item_id' => $rewardItem['id'],
                    ]);
                    $existingReward = $rewardInventoryStatement->fetch();

                    if ($existingReward) {
                        $rewardInventoryUpdate = $pdo->prepare(
                            'UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id'
                        );
                        $rewardInventoryUpdate->execute([
                            'quantity' => (int) $existingReward['quantity'] + 1,
                            'inventory_id' => $existingReward['id'],
                        ]);
                    } else {
                        $rewardInventoryInsert = $pdo->prepare(
                            'INSERT INTO inventory (character_id, item_id, quantity, is_equipped)
                             VALUES (:character_id, :item_id, 1, 0)'
                        );
                        $rewardInventoryInsert->execute([
                            'character_id' => $player['character_id'],
                            'item_id' => $rewardItem['id'],
                        ]);
                    }
                    $rewardItemName = $rewardItem['name'];
                }
            }

            $logVictory = $pdo->prepare(
                'INSERT INTO battle_logs (character_id, monster_id, result, xp_gained, gold_gained)
                 VALUES (:character_id, :monster_id, :result, :xp_gained, :gold_gained)'
            );
            $logVictory->execute([
                'character_id' => $player['character_id'],
                'monster_id' => $battleMonsterId,
                'result' => 'victory',
                'xp_gained' => $earnedXp,
                'gold_gained' => $earnedGold,
            ]);

            $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
            $updatedPotions = gameLoadPotions($pdo, (int) $player['character_id']);
            $updatedInventory = gameLoadInventory($pdo, (int) $player['character_id']);
            $victoryStats = null;
            if ($isShadowKnightBattle) {
                $defeatedCount = $pdo->prepare(
                    'SELECT COUNT(*) FROM battle_logs
                     WHERE character_id = :character_id AND result = :result'
                );
                $defeatedCount->execute([
                    'character_id' => $player['character_id'],
                    'result' => 'victory',
                ]);
                $victoryStats = [
                    'level' => (int) $updatedPlayer['level'],
                    'gold' => (int) $updatedPlayer['gold'],
                    'monstersDefeated' => (int) $defeatedCount->fetchColumn(),
                ];
            }
            $pdo->commit();
            unset($_SESSION['active_battle']);

            $message = 'You dealt ' . $damage . ' damage and defeated ' . $battle['monster_name'] . '! '
                . '+' . $earnedXp . ' XP, +' . $earnedGold . ' Gold.';
            if ($questCompleted) {
                $message .= ' Pembersihan Hutan is complete!';
                if ($rewardItemName !== null) {
                    $message .= ' You received ' . $rewardItemName . '.';
                }
            }
            if ($leveledUp) {
                $message .= ' Level up! You are now level ' . $updatedLevel . '.';
            }

            gameRespond(200, [
                'ok' => true,
                'result' => 'victory',
                'message' => $message,
                'player' => gamePlayerState($updatedPlayer, $updatedPotions['quantity']),
                'inventory' => $updatedInventory,
                'damage' => $damage,
                'monsterDamage' => 0,
                'healing' => 0,
                'powerStrikeCooldown' => (int) $battle['power_strike_cooldown'],
                'leveled_up' => $leveledUp,
                'finalBoss' => $isShadowKnightBattle,
                'victoryStats' => $victoryStats,
                'quest' => [
                    'progress' => $newProgress,
                    'targetCount' => (int) $quest['target_count'],
                    'status' => $newStatus,
                ],
                'rewards' => [
                    'xp' => $earnedXp,
                    'gold' => $earnedGold,
                    'item' => $rewardItemName,
                ],
            ]);
        }

        $playerTurnMessage = $action === 'power_strike'
            ? 'Power Strike dealt ' . $damage . ' damage!'
            : 'You dealt ' . $damage . ' damage!';
    } else {
        if ($potions['quantity'] <= 0) {
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'result' => 'continue',
                'turnPassed' => false,
                'message' => 'You have no Health Potions left.',
                'player' => gamePlayerState($player, 0),
                'inventory' => gameLoadInventory($pdo, (int) $player['character_id']),
                'damage' => 0,
                'monsterDamage' => 0,
                'healing' => 0,
                'powerStrikeCooldown' => $powerStrikeCooldown,
                'monster' => [
                    'name' => $battle['monster_name'],
                    'hp' => (int) $battle['monster_hp'],
                    'maxHp' => (int) $battle['monster_max_hp'],
                ],
                'quest' => gamePlayerQuestState($playerQuest, $quest),
            ]);
        }

        if ((int) $player['hp'] >= (int) $player['max_hp']) {
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'result' => 'continue',
                'turnPassed' => false,
                'message' => 'Your health is already full.',
                'player' => gamePlayerState($player, $potions['quantity']),
                'inventory' => gameLoadInventory($pdo, (int) $player['character_id']),
                'damage' => 0,
                'monsterDamage' => 0,
                'healing' => 0,
                'powerStrikeCooldown' => $powerStrikeCooldown,
                'monster' => [
                    'name' => $battle['monster_name'],
                    'hp' => (int) $battle['monster_hp'],
                    'maxHp' => (int) $battle['monster_max_hp'],
                ],
                'quest' => gamePlayerQuestState($playerQuest, $quest),
            ]);
        }

        $inventoryRow = null;
        foreach ($potions['rows'] as $row) {
            if ((int) $row['quantity'] > 0) {
                $inventoryRow = $row;
                break;
            }
        }

        if (!$inventoryRow) {
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'result' => 'continue',
                'turnPassed' => false,
                'message' => 'You have no Health Potions left.',
                'player' => gamePlayerState($player, 0),
                'inventory' => gameLoadInventory($pdo, (int) $player['character_id']),
                'damage' => 0,
                'monsterDamage' => 0,
                'healing' => 0,
                'powerStrikeCooldown' => $powerStrikeCooldown,
                'monster' => [
                    'name' => $battle['monster_name'],
                    'hp' => (int) $battle['monster_hp'],
                    'maxHp' => (int) $battle['monster_max_hp'],
                ],
                'quest' => gamePlayerQuestState($playerQuest, $quest),
            ]);
        }

        $healAmount = min(30, (int) $player['max_hp'] - (int) $player['hp']);
        $consumePotion = $pdo->prepare(
            'UPDATE inventory SET quantity = :quantity WHERE id = :inventory_id'
        );
        $consumePotion->execute([
            'quantity' => (int) $inventoryRow['quantity'] - 1,
            'inventory_id' => $inventoryRow['id'],
        ]);

        $player['hp'] = (int) $player['hp'] + $healAmount;
        $healingAmount = $healAmount;
        $playerTurnMessage = 'You used a Health Potion and restored ' . $healAmount . ' HP.';
    }

    if ($action !== 'power_strike') {
        $battle['power_strike_cooldown'] = max(
            0,
            (int) ($battle['power_strike_cooldown'] ?? $powerStrikeCooldown) - 1
        );
    }

    $monsterDamage = max(1, (int) $battle['monster_attack'] - (int) $player['defence']);
    $newPlayerHp = max(0, (int) $player['hp'] - $monsterDamage);

    if ($newPlayerHp === 0) {
        $logDefeat = $pdo->prepare(
            'INSERT INTO battle_logs (character_id, monster_id, result, xp_gained, gold_gained)
             VALUES (:character_id, :monster_id, :result, 0, 0)'
        );
        $logDefeat->execute([
            'character_id' => $player['character_id'],
            'monster_id' => $battleMonsterId,
            'result' => 'defeat',
        ]);
        $respawn = $pdo->prepare(
            'UPDATE player_progress
             SET current_map_id = :map_id, pos_x = :pos_x, pos_y = :pos_y
             WHERE character_id = :character_id'
        );
        $respawn->execute([
            'map_id' => 1,
            'pos_x' => 730,
            'pos_y' => 300,
            'character_id' => $player['character_id'],
        ]);
        $restoreHealth = $pdo->prepare('UPDATE characters SET hp = :hp WHERE id = :character_id');
        $restoreHealth->execute([
            'hp' => 1,
            'character_id' => $player['character_id'],
        ]);
        $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
        $updatedPotions = gameLoadPotions($pdo, (int) $player['character_id']);
        $updatedInventory = gameLoadInventory($pdo, (int) $player['character_id']);
        $pdo->commit();
        unset($_SESSION['active_battle']);

        gameRespond(200, [
            'ok' => true,
            'result' => 'defeat',
            'message' => $playerTurnMessage
                . ' ' . $battle['monster_name'] . ' dealt ' . $monsterDamage
                . ' damage. You were defeated and returned to Emerald Village with 1 HP.',
            'player' => gamePlayerState($updatedPlayer, $updatedPotions['quantity']),
            'inventory' => $updatedInventory,
            'damage' => $damage,
            'monsterDamage' => $monsterDamage,
            'healing' => $healingAmount,
            'powerStrikeCooldown' => (int) $battle['power_strike_cooldown'],
            'quest' => gamePlayerQuestState($playerQuest, $quest),
            'map' => [
                'id' => 1,
                'name' => 'Emerald Village',
                'x' => 730,
                'y' => 300,
            ],
        ]);
    }

    $saveHealth = $pdo->prepare('UPDATE characters SET hp = :hp WHERE id = :character_id');
    $saveHealth->execute([
        'hp' => $newPlayerHp,
        'character_id' => $player['character_id'],
    ]);
    $player['hp'] = $newPlayerHp;
    $battle['monster_hp'] = (int) $battle['monster_hp'];
    $potionsAfterTurn = gameLoadPotions($pdo, (int) $player['character_id']);
    $inventoryAfterTurn = gameLoadInventory($pdo, (int) $player['character_id']);
    $playerAfterTurn = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);

    $pdo->commit();
    $_SESSION['active_battle'] = $battle;
    gameRespond(200, [
        'ok' => true,
        'result' => 'continue',
        'turnPassed' => true,
        'message' => $playerTurnMessage . ' ' . $battle['monster_name'] . ' dealt ' . $monsterDamage . ' damage!',
        'player' => gamePlayerState($playerAfterTurn, $potionsAfterTurn['quantity']),
        'inventory' => $inventoryAfterTurn,
        'damage' => $damage,
        'monsterDamage' => $monsterDamage,
        'healing' => $healingAmount,
        'powerStrikeCooldown' => (int) $battle['power_strike_cooldown'],
        'monster' => [
            'name' => $battle['monster_name'],
            'hp' => (int) $battle['monster_hp'],
            'maxHp' => (int) $battle['monster_max_hp'],
        ],
        'quest' => gamePlayerQuestState($playerQuest, $quest),
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Game action database error: ' . $exception->getMessage());
    gameRespond(500, ['ok' => false, 'error' => 'The game action could not be saved. Please try again.']);
}
