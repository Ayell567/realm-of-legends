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
                   c.gold, c.attack, c.defence, p.current_map_id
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

function gamePlayerState(array $player, int $potionCount): array
{
    return [
        'name' => $player['name'],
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

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (
    !isset($_SESSION['game_csrf_token']) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION['game_csrf_token'], $csrfToken)
) {
    gameRespond(403, ['ok' => false, 'error' => 'Your game session expired. Reload the page and try again.']);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    gameRespond(400, ['ok' => false, 'error' => 'Invalid game request.']);
}

$action = $input['action'] ?? '';
if (!in_array($action, ['travel', 'start_battle', 'attack', 'use_potion', 'run'], true)) {
    gameRespond(400, ['ok' => false, 'error' => 'Unknown game action.']);
}

try {
    $pdo->beginTransaction();
    $player = gameLoadPlayer($pdo, (int) $_SESSION['user_id'], true);
    if (!$player) {
        gameAbort($pdo, 404, 'No character progress was found.');
    }

    if ($action === 'travel') {
        if (!empty($_SESSION['active_battle'])) {
            gameAbort($pdo, 409, 'Finish or leave the current battle before travelling.');
        }

        $targetMapId = filter_var($input['target_map_id'] ?? null, FILTER_VALIDATE_INT);
        $x = isset($input['x']) && is_numeric($input['x']) ? (float) $input['x'] : -1;
        $y = isset($input['y']) && is_numeric($input['y']) ? (float) $input['y'] : -1;
        $currentMapId = (int) $player['current_map_id'];
        $validExit = (
            $currentMapId === 1 &&
            $targetMapId === 2 &&
            $x >= 748 &&
            $y >= 260 &&
            $y <= 340
        ) || (
            $currentMapId === 2 &&
            $targetMapId === 1 &&
            $x <= 52 &&
            $y >= 260 &&
            $y <= 340
        );

        if (!$validExit) {
            gameAbort($pdo, 400, 'Move to the marked exit to travel between maps.');
        }

        $spawnX = $targetMapId === 2 ? 70 : 730;
        $spawnY = 300;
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
        if ((int) $player['current_map_id'] !== 2) {
            gameAbort($pdo, 409, 'Forest Slimes can only be fought in Shadow Forest.');
        }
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

        $activeBattle = $_SESSION['active_battle'] ?? null;
        if (is_array($activeBattle)) {
            if (
                (int) ($activeBattle['character_id'] ?? 0) !== (int) $player['character_id'] ||
                (int) ($activeBattle['slime_index'] ?? -1) !== $slimeIndex
            ) {
                gameAbort($pdo, 409, 'Another battle is already in progress.');
            }
            $monsterHp = (int) $activeBattle['monster_hp'];
        } else {
            if ((int) $player['hp'] <= 0) {
                gameAbort($pdo, 409, 'Your character needs at least 1 HP to start a battle.');
            }
            $monsterHp = (int) $quest['monster_hp'];
        }

        $potions = gameLoadPotions($pdo, (int) $player['character_id']);
        $battle = $activeBattle ?: [
            'character_id' => (int) $player['character_id'],
            'slime_index' => $slimeIndex,
            'monster_id' => (int) $quest['monster_id'],
            'monster_name' => $quest['monster_name'],
            'monster_hp' => $monsterHp,
            'monster_max_hp' => (int) $quest['monster_hp'],
            'monster_attack' => (int) $quest['monster_attack'],
            'monster_defence' => (int) $quest['monster_defence'],
            'monster_xp_reward' => (int) $quest['monster_xp_reward'],
            'monster_gold_reward' => (int) $quest['monster_gold_reward'],
        ];

        $pdo->commit();
        $_SESSION['active_battle'] = $battle;
        gameRespond(200, [
            'ok' => true,
            'slimeIndex' => $slimeIndex,
            'player' => gamePlayerState($player, $potions['quantity']),
            'monster' => [
                'name' => $battle['monster_name'],
                'hp' => $monsterHp,
                'maxHp' => (int) $battle['monster_max_hp'],
            ],
            'quest' => gamePlayerQuestState($playerQuest, $quest),
        ]);
    }

    $battle = $_SESSION['active_battle'] ?? null;
    if (
        !is_array($battle) ||
        (int) ($battle['character_id'] ?? 0) !== (int) $player['character_id'] ||
        (int) $player['current_map_id'] !== 2
    ) {
        gameAbort($pdo, 409, 'There is no active Forest Slime battle.');
    }

    if ($action === 'run') {
        $potions = gameLoadPotions($pdo, (int) $player['character_id']);
        $pdo->commit();
        unset($_SESSION['active_battle']);
        gameRespond(200, [
            'ok' => true,
            'result' => 'run',
            'message' => 'You escaped safely. The Forest Slime is still in the forest.',
            'player' => gamePlayerState($player, $potions['quantity']),
            'quest' => gamePlayerQuestState($playerQuest, $quest),
        ]);
    }

    $potions = gameLoadPotions($pdo, (int) $player['character_id'], true);
    $playerTurnMessage = '';

    if ($action === 'attack') {
        $damage = max(1, (int) $player['attack'] - (int) $battle['monster_defence']);
        $battle['monster_hp'] = max(0, (int) $battle['monster_hp'] - $damage);

        if ((int) $battle['monster_hp'] === 0) {
            $currentProgress = (int) $playerQuest['progress'];
            if ($playerQuest['status'] !== 'active' || $currentProgress >= (int) $quest['target_count']) {
                gameAbort($pdo, 409, 'This quest no longer has an active slime encounter.');
            }

            $newProgress = min((int) $quest['target_count'], $currentProgress + 1);
            $questCompleted = $newProgress >= (int) $quest['target_count'];
            $newStatus = $questCompleted ? 'completed' : 'active';
            $earnedXp = (int) $battle['monster_xp_reward']
                + ($questCompleted ? (int) $quest['quest_xp_reward'] : 0);
            $earnedGold = (int) $battle['monster_gold_reward']
                + ($questCompleted ? (int) $quest['quest_gold_reward'] : 0);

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

            $rewardUpdate = $pdo->prepare(
                'UPDATE characters
                 SET xp = xp + :xp_reward, gold = gold + :gold_reward
                 WHERE id = :character_id'
            );
            $rewardUpdate->execute([
                'xp_reward' => $earnedXp,
                'gold_reward' => $earnedGold,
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

            $updatedPlayer = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);
            $updatedPotions = gameLoadPotions($pdo, (int) $player['character_id']);
            $pdo->commit();
            unset($_SESSION['active_battle']);

            $message = 'You dealt ' . $damage . ' damage and defeated Forest Slime! '
                . '+' . $earnedXp . ' XP, +' . $earnedGold . ' Gold.';
            if ($questCompleted) {
                $message .= ' Pembersihan Hutan is complete!';
                if ($rewardItemName !== null) {
                    $message .= ' You received ' . $rewardItemName . '.';
                }
            }

            gameRespond(200, [
                'ok' => true,
                'result' => 'victory',
                'message' => $message,
                'player' => gamePlayerState($updatedPlayer, $updatedPotions['quantity']),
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

        $playerTurnMessage = 'You dealt ' . $damage . ' damage!';
    } else {
        if ($potions['quantity'] <= 0) {
            $pdo->commit();
            gameRespond(200, [
                'ok' => true,
                'result' => 'continue',
                'turnPassed' => false,
                'message' => 'You have no Health Potions left.',
                'player' => gamePlayerState($player, 0),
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
        $playerTurnMessage = 'You used a Health Potion and restored ' . $healAmount . ' HP.';
    }

    $monsterDamage = max(1, (int) $battle['monster_attack'] - (int) $player['defence']);
    $newPlayerHp = max(0, (int) $player['hp'] - $monsterDamage);

    if ($newPlayerHp === 0) {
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
        $pdo->commit();
        unset($_SESSION['active_battle']);

        gameRespond(200, [
            'ok' => true,
            'result' => 'defeat',
            'message' => $playerTurnMessage
                . ' Forest Slime dealt ' . $monsterDamage
                . ' damage. You were defeated and returned to Emerald Village with 1 HP.',
            'player' => gamePlayerState($updatedPlayer, $updatedPotions['quantity']),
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
    $playerAfterTurn = gameLoadPlayer($pdo, (int) $_SESSION['user_id']);

    $pdo->commit();
    $_SESSION['active_battle'] = $battle;
    gameRespond(200, [
        'ok' => true,
        'result' => 'continue',
        'turnPassed' => true,
        'message' => $playerTurnMessage . ' Forest Slime dealt ' . $monsterDamage . ' damage!',
        'player' => gamePlayerState($playerAfterTurn, $potionsAfterTurn['quantity']),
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
