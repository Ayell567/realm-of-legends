<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$statement = $pdo->prepare(
    'SELECT c.id, c.name, c.level, c.hp, c.max_hp, c.xp, c.gold,
            c.attack AS base_attack, c.defence AS base_defence,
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
            p.current_map_id, p.pos_x, p.pos_y,
            m.name AS map_name, m.width AS map_width, m.height AS map_height
     FROM characters c
     INNER JOIN player_progress p ON p.character_id = c.id
     INNER JOIN maps m ON m.id = p.current_map_id
     WHERE c.user_id = :user_id
     LIMIT 1'
);
$statement->execute(['user_id' => $_SESSION['user_id']]);
$player = $statement->fetch();

if (!$player) {
    $characterStatement = $pdo->prepare(
        'SELECT id FROM characters WHERE user_id = :user_id LIMIT 1'
    );
    $characterStatement->execute(['user_id' => $_SESSION['user_id']]);

    if (!$characterStatement->fetch()) {
        header('Location: ../character/create.php');
        exit;
    }

    http_response_code(500);
    exit('Unable to load the character location. Check that the character has saved progress and a valid map.');
}

$ruinsMapStatement = $pdo->prepare(
    'SELECT id, name, width, height FROM maps WHERE name = :map_name LIMIT 1'
);
$ruinsMapStatement->execute(['map_name' => 'Dark Ruins']);
$ruinsMap = $ruinsMapStatement->fetch();
if (!$ruinsMap) {
    http_response_code(500);
    exit('The Dark Ruins map is missing. Import database/phase9.sql, then reload this page.');
}

$shadowKnightStatement = $pdo->prepare(
    'SELECT id, name, hp, attack, defence, xp_reward, gold_reward
     FROM monsters
     WHERE map_id = :map_id AND name = :monster_name
     LIMIT 1'
);
$shadowKnightStatement->execute([
    'map_id' => $ruinsMap['id'],
    'monster_name' => 'Shadow Knight',
]);
$shadowKnight = $shadowKnightStatement->fetch();
if (!$shadowKnight) {
    http_response_code(500);
    exit('The Shadow Knight data is missing. Import database/phase9.sql, then reload this page.');
}

$maxHp = max(1, (int) $player['max_hp']);
$hp = max(0, min($maxHp, (int) $player['hp']));
$questStatement = $pdo->prepare(
    'SELECT q.id, q.title, q.target_count, q.xp_reward, q.gold_reward, q.reward_item_id,
            m.id AS monster_id, m.name AS monster_name, m.hp AS monster_hp,
            m.attack AS monster_attack, m.defence AS monster_defence,
            m.xp_reward AS monster_xp_reward, m.gold_reward AS monster_gold_reward
     FROM quests q
     INNER JOIN monsters m ON m.id = q.target_monster_id
     WHERE q.title = :quest_title AND m.name = :monster_name AND m.map_id = :map_id
     LIMIT 1'
);
$questStatement->execute([
    'quest_title' => 'Pembersihan Hutan',
    'monster_name' => 'Forest Slime',
    'map_id' => 2,
]);
$quest = $questStatement->fetch();

if (!$quest) {
    http_response_code(500);
    exit('The Forest Slime quest data is missing from the database.');
}

$playerQuestStatement = $pdo->prepare(
    'SELECT id, progress, status FROM player_quests
     WHERE character_id = :character_id AND quest_id = :quest_id
     ORDER BY id DESC
     LIMIT 1'
);
$playerQuestStatement->execute([
    'character_id' => $player['id'],
    'quest_id' => $quest['id'],
]);
$playerQuest = $playerQuestStatement->fetch();

if (!$playerQuest) {
    $createPlayerQuest = $pdo->prepare(
        'INSERT INTO player_quests (character_id, quest_id, progress, status)
         VALUES (:character_id, :quest_id, 0, :status)'
    );
    $createPlayerQuest->execute([
        'character_id' => $player['id'],
        'quest_id' => $quest['id'],
        'status' => 'active',
    ]);
    $playerQuest = [
        'progress' => 0,
        'status' => 'active',
    ];
}

$potionStatement = $pdo->prepare(
    'SELECT i.id, COALESCE(SUM(inv.quantity), 0) AS quantity
     FROM items i
     LEFT JOIN inventory inv
       ON inv.item_id = i.id AND inv.character_id = :character_id
     WHERE i.name = :item_name
     GROUP BY i.id
     LIMIT 1'
);
$potionStatement->execute([
    'character_id' => $player['id'],
    'item_name' => 'Health Potion',
]);
$potion = $potionStatement->fetch() ?: ['id' => 0, 'quantity' => 0];

if (empty($_SESSION['game_csrf_token'])) {
    $_SESSION['game_csrf_token'] = bin2hex(random_bytes(32));
}

$shopStatement = $pdo->prepare(
    'SELECT id, name, type, description, hp_restore, attack_bonus, defence_bonus, price
     FROM items
     WHERE name IN (:potion_name, :weapon_name, :shield_name)
     ORDER BY id'
);
$shopStatement->execute([
    'potion_name' => 'Health Potion',
    'weapon_name' => 'Wooden Sword',
    'shield_name' => 'Wooden Shield',
]);
$shopItems = $shopStatement->fetchAll();

$inventoryStatement = $pdo->prepare(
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
$inventoryStatement->execute(['character_id' => $player['id']]);
$inventory = $inventoryStatement->fetchAll();

$goblinStatement = $pdo->prepare(
    'SELECT id, name, hp, attack, defence, xp_reward, gold_reward
     FROM monsters
     WHERE map_id = :map_id AND name = :monster_name
     LIMIT 1'
);
$goblinStatement->execute([
    'map_id' => 2,
    'monster_name' => 'Wild Goblin',
]);
$goblin = $goblinStatement->fetch();

if (!$goblin) {
    http_response_code(500);
    exit('The Wild Goblin data is missing from the database.');
}

$goblinLogStatement = $pdo->prepare(
    'SELECT 1 FROM battle_logs
     WHERE character_id = :character_id AND monster_id = :monster_id AND result = :result
     LIMIT 1'
);
$goblinLogStatement->execute([
    'character_id' => $player['id'],
    'monster_id' => $goblin['id'],
    'result' => 'victory',
]);
$goblinDefeated = (bool) $goblinLogStatement->fetch();

$knightLogStatement = $pdo->prepare(
    'SELECT 1 FROM battle_logs
     WHERE character_id = :character_id AND monster_id = :monster_id AND result = :result
     LIMIT 1'
);
$knightLogStatement->execute([
    'character_id' => $player['id'],
    'monster_id' => $shadowKnight['id'],
    'result' => 'victory',
]);
$shadowKnightDefeated = (bool) $knightLogStatement->fetch();

$treasureStatement = $pdo->prepare(
    'SELECT 1 FROM player_treasures
     WHERE character_id = :character_id AND treasure_key = :treasure_key
     LIMIT 1'
);
$treasureStatement->execute([
    'character_id' => $player['id'],
    'treasure_key' => 'dark_ruins_chest',
]);
$treasureChestOpened = (bool) $treasureStatement->fetch();

$activeBattle = $_SESSION['active_battle'] ?? null;
if (
    !is_array($activeBattle) ||
    (int) ($activeBattle['character_id'] ?? 0) !== (int) $player['id'] ||
    !in_array((int) $player['current_map_id'], [2, (int) $ruinsMap['id']], true)
) {
    $activeBattle = null;
}

$gameData = [
    'player' => [
        'id' => (int) $player['id'],
        'x' => (float) $player['pos_x'],
        'y' => (float) $player['pos_y'],
        'name' => $player['name'],
        'level' => (int) $player['level'],
        'hp' => $hp,
        'maxHp' => $maxHp,
        'baseAttack' => (int) $player['base_attack'],
        'baseDefence' => (int) $player['base_defence'],
        'attack' => (int) $player['attack'],
        'defence' => (int) $player['defence'],
        'xp' => (int) $player['xp'],
        'gold' => (int) $player['gold'],
    ],
    'map' => [
        'id' => (int) $player['current_map_id'],
        'name' => $player['map_name'],
        'width' => (int) $player['map_width'],
        'height' => (int) $player['map_height'],
    ],
    'maps' => [
        'village' => 1,
        'forest' => 2,
        'ruins' => (int) $ruinsMap['id'],
    ],
    'quest' => [
        'id' => (int) $quest['id'],
        'title' => $quest['title'],
        'progress' => min((int) $playerQuest['progress'], (int) $quest['target_count']),
        'targetCount' => (int) $quest['target_count'],
        'status' => $playerQuest['status'],
    ],
    'monster' => [
        'id' => (int) $quest['monster_id'],
        'name' => $quest['monster_name'],
        'hp' => (int) $quest['monster_hp'],
        'attack' => (int) $quest['monster_attack'],
        'defence' => (int) $quest['monster_defence'],
    ],
    'goblin' => [
        'id' => (int) $goblin['id'],
        'name' => $goblin['name'],
        'hp' => (int) $goblin['hp'],
        'attack' => (int) $goblin['attack'],
        'defence' => (int) $goblin['defence'],
        'xpReward' => (int) $goblin['xp_reward'],
        'goldReward' => (int) $goblin['gold_reward'],
    ],
    'goblinDefeated' => $goblinDefeated,
    'shadowKnight' => [
        'id' => (int) $shadowKnight['id'],
        'name' => $shadowKnight['name'],
        'hp' => (int) $shadowKnight['hp'],
        'attack' => (int) $shadowKnight['attack'],
        'defence' => (int) $shadowKnight['defence'],
        'xpReward' => (int) $shadowKnight['xp_reward'],
        'goldReward' => (int) $shadowKnight['gold_reward'],
    ],
    'shadowKnightDefeated' => $shadowKnightDefeated,
    'treasureChestOpened' => $treasureChestOpened,
    'shopItems' => array_map(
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
            ];
        },
        $shopItems
    ),
    'inventory' => array_map(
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
        $inventory
    ),
    'potion' => [
        'id' => (int) $potion['id'],
        'quantity' => (int) $potion['quantity'],
    ],
    'csrfToken' => $_SESSION['game_csrf_token'],
    'activeBattle' => $activeBattle ? [
        'monsterId' => (int) ($activeBattle['monster_id'] ?? 1),
        'slimeIndex' => (int) ($activeBattle['slime_index'] ?? -1),
        'monsterHp' => (int) $activeBattle['monster_hp'],
        'powerStrikeCooldown' => (int) ($activeBattle['power_strike_cooldown'] ?? 0),
    ] : null,
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($player['map_name'], ENT_QUOTES, 'UTF-8') ?> | Realm of Legends</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/game.css">
</head>
<body class="game-body">
    <main class="game-layout">
        <div class="level-up-toast" id="level-up-toast" role="status" aria-live="assertive" hidden></div>
        <div class="treasure-toast" id="treasure-toast" role="status" aria-live="assertive" hidden></div>
        <header class="game-hud">
            <div class="hud-identity">
                <span class="hud-kicker">Adventurer</span>
                <strong><?= htmlspecialchars($player['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="hud-level" id="hud-level">Level <?= (int) $player['level'] ?></span>
            </div>

            <div class="hud-vitals">
                <div class="vital-labels"><span>HP</span><span id="hud-hp-text"><?= $hp ?> / <?= $maxHp ?></span></div>
                <div class="hp-track" role="meter" aria-label="Health" aria-valuemin="0"
                     id="hud-hp-meter" aria-valuemax="<?= $maxHp ?>" aria-valuenow="<?= $hp ?>">
                    <span id="hud-hp-bar" style="width: <?= (int) round(($hp / $maxHp) * 100) ?>%"></span>
                </div>
            </div>
            <div class="hud-resource"><span>XP</span><strong id="hud-xp"><?= (int) $player['xp'] ?></strong></div>
            <div class="hud-resource"><span>Gold</span><strong id="hud-gold"><?= (int) $player['gold'] ?></strong></div>
            <div class="hud-actions">
                <span class="save-indicator" id="save-indicator" role="status" aria-live="polite" hidden>Saved</span>
                <button class="hud-inventory-button" id="inventory-toggle" type="button">Inventory <kbd>I</kbd></button>
                <button class="hud-sound-button" id="sound-toggle" type="button" aria-pressed="false">Mute</button>
                <a class="hud-back" href="../character/dashboard.php">Back to Dashboard</a>
            </div>
        </header>

        <section class="world-panel" aria-labelledby="world-title">
            <div class="world-heading">
                <div>
                    <span class="hud-kicker">Current location</span>
                    <h1 id="world-title"><?= htmlspecialchars($player['map_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
                <span class="world-coordinate" id="world-coordinate" aria-live="polite"></span>
            </div>
            <div class="quest-tracker" id="quest-tracker" aria-live="polite">
                <strong><?= htmlspecialchars($quest['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span id="quest-counter">
                    <?php if ((int) $playerQuest['progress'] >= (int) $quest['target_count']): ?>
                        Quest complete! The Forest Slimes have been defeated.
                    <?php else: ?>
                        <?= htmlspecialchars($quest['title'], ENT_QUOTES, 'UTF-8') ?>:
                        <?= (int) $playerQuest['progress'] ?>/<?= (int) $quest['target_count'] ?> Slimes defeated
                    <?php endif; ?>
                </span>
            </div>

            <div class="canvas-frame">
                <canvas id="game-canvas" width="800" height="600"
                        aria-label="<?= htmlspecialchars($player['map_name'], ENT_QUOTES, 'UTF-8') ?> game world">
                    Your browser does not support the HTML canvas.
                </canvas>
                <div class="interaction-prompt" id="interaction-prompt" hidden>
                    <span>Press</span> <kbd>E</kbd> <span>to interact</span>
                </div>
                <section class="dialogue-box" id="elder-dialogue" role="dialog"
                         aria-labelledby="elder-dialogue-title" hidden>
                    <div class="dialogue-heading">
                        <div>
                            <span class="dialogue-kicker">Emerald Village</span>
                            <h2 id="elder-dialogue-title">Village Elder</h2>
                        </div>
                        <button class="dialogue-close" id="dialogue-close" type="button"
                                aria-label="Close dialogue">&times;</button>
                    </div>
                    <p>Greetings, traveler. The forest grows restless, and our village needs your help.</p>
                    <p class="quest-introduction">
                        <strong>First quest</strong>
                        Pembersihan Hutan: Defeat 3 Forest Slimes in Shadow Forest.
                    </p>
                    <span class="dialogue-dismiss">Press E or close this message to continue</span>
                </section>
                <section class="battle-overlay" id="battle-overlay" role="dialog"
                         aria-labelledby="battle-title" aria-modal="true" hidden>
                    <div class="battle-card">
                        <div class="battle-heading">
                            <span class="dialogue-kicker">Turn-based encounter</span>
                            <h2 id="battle-title">A Forest Slime attacks!</h2>
                        </div>
                        <div class="battle-combatants">
                            <div class="combatant" id="player-combatant">
                                <div class="combatant-label">
                                    <strong id="battle-player-name"></strong>
                                    <span id="battle-player-hp-text"></span>
                                </div>
                                <div class="battle-hp-track"><span id="battle-player-hp-bar"></span></div>
                                <span class="floating-feedback damage-feedback" id="player-damage-float" aria-hidden="true"></span>
                                <span class="floating-feedback heal-feedback" id="player-heal-float" aria-hidden="true"></span>
                            </div>
                            <div class="battle-versus">VS</div>
                            <div class="combatant" id="monster-combatant">
                                <div class="combatant-label">
                                    <strong id="battle-monster-name">Forest Slime</strong>
                                    <span id="battle-monster-hp-text"></span>
                                </div>
                                <div class="battle-hp-track monster-hp-track"><span id="battle-monster-hp-bar"></span></div>
                                <span class="floating-feedback damage-feedback" id="monster-damage-float" aria-hidden="true"></span>
                            </div>
                        </div>
                        <p class="battle-log" id="battle-log" aria-live="polite">Choose your action.</p>
                        <div class="battle-actions">
                            <button type="button" class="battle-action battle-attack" id="battle-attack">Attack</button>
                            <button type="button" class="battle-action battle-power" id="battle-power">Power Strike</button>
                            <button type="button" class="battle-action" id="battle-potion">
                                Use Potion <span id="battle-potion-count"></span>
                            </button>
                            <button type="button" class="battle-action battle-run" id="battle-run">Run</button>
                        </div>
                    </div>
                </section>
                <section class="feature-modal" id="shop-overlay" role="dialog"
                         aria-labelledby="shop-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Emerald Village</span>
                                <h2 id="shop-title">Village Merchant</h2>
                            </div>
                            <div class="feature-modal-tools">
                                <span>Your Gold: <strong id="shop-gold"><?= (int) $player['gold'] ?></strong></span>
                                <button class="dialogue-close" id="shop-close" type="button"
                                        aria-label="Close shop">&times;</button>
                            </div>
                        </div>
                        <p class="feature-modal-intro">Useful supplies and simple gear for the road ahead.</p>
                        <div class="shop-items" id="shop-items"></div>
                    </div>
                </section>
                <section class="feature-modal" id="inventory-overlay" role="dialog"
                         aria-labelledby="inventory-title" aria-modal="true" hidden>
                    <div class="feature-modal-card">
                        <div class="feature-modal-heading">
                            <div>
                                <span class="dialogue-kicker">Adventurer's pack</span>
                                <h2 id="inventory-title">Inventory</h2>
                            </div>
                            <button class="dialogue-close" id="inventory-close" type="button"
                                    aria-label="Close inventory">&times;</button>
                        </div>
                        <p class="inventory-stat-line" id="inventory-stat-line"></p>
                        <div class="inventory-items" id="inventory-items"></div>
                    </div>
                </section>
                <section class="victory-overlay" id="victory-overlay" role="dialog"
                         aria-labelledby="victory-title" aria-modal="true" hidden>
                    <div class="victory-card">
                        <span class="victory-kicker">The kingdom is free</span>
                        <h2 id="victory-title">VICTORY</h2>
                        <p class="victory-subtitle">Realm Saved!</p>
                        <div class="victory-stats">
                            <div><strong id="final-level">1</strong><span>Level</span></div>
                            <div><strong id="final-gold">0</strong><span>Gold</span></div>
                            <div><strong id="final-monsters">0</strong><span>Monsters Defeated</span></div>
                        </div>
                        <div class="victory-actions">
                            <button class="victory-continue" id="continue-exploring" type="button">
                                Continue Exploring
                            </button>
                            <a href="../character/dashboard.php">Return to Dashboard</a>
                        </div>
                    </div>
                </section>
            </div>

            <p class="game-status" id="game-status" role="status" aria-live="polite" hidden></p>
            <ul class="control-legend" aria-label="Game controls">
                <li><kbd>WASD / Arrows</kbd><span>Move</span></li>
                <li><kbd>E</kbd><span>Interact / Open Chest</span></li>
                <li><kbd>I</kbd><span>Inventory</span></li>
                <li><kbd>M</kbd><span>Mute / Unmute Audio</span></li>
                <li><kbd>Esc</kbd><span>Close / Run from Battle</span></li>
            </ul>
        </section>
    </main>

    <script id="game-data" type="application/json"><?= json_encode(
        $gameData,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?></script>
    <script src="audio.js" defer></script>
    <script src="game.js" defer></script>
</body>
</html>
