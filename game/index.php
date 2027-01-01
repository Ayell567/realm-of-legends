<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$statement = $pdo->prepare(
    'SELECT c.id, c.name, c.level, c.hp, c.max_hp, c.xp, c.gold,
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

$maxHp = max(1, (int) $player['max_hp']);
$hp = max(0, min($maxHp, (int) $player['hp']));
$gameData = [
    'player' => [
        'x' => (float) $player['pos_x'],
        'y' => (float) $player['pos_y'],
        'name' => $player['name'],
    ],
    'map' => [
        'id' => (int) $player['current_map_id'],
        'name' => $player['map_name'],
        'width' => (int) $player['map_width'],
        'height' => (int) $player['map_height'],
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Emerald Village | Realm of Legends</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/game.css">
</head>
<body class="game-body">
    <main class="game-layout">
        <header class="game-hud">
            <div class="hud-identity">
                <span class="hud-kicker">Adventurer</span>
                <strong><?= htmlspecialchars($player['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="hud-level">Level <?= (int) $player['level'] ?></span>
            </div>

            <div class="hud-vitals">
                <div class="vital-labels"><span>HP</span><span><?= $hp ?> / <?= $maxHp ?></span></div>
                <div class="hp-track" role="meter" aria-label="Health" aria-valuemin="0"
                     aria-valuemax="<?= $maxHp ?>" aria-valuenow="<?= $hp ?>">
                    <span style="width: <?= (int) round(($hp / $maxHp) * 100) ?>%"></span>
                </div>
            </div>

            <div class="hud-resource"><span>XP</span><strong><?= (int) $player['xp'] ?></strong></div>
            <div class="hud-resource"><span>Gold</span><strong><?= (int) $player['gold'] ?></strong></div>
            <a class="hud-back" href="../character/dashboard.php">Back to Dashboard</a>
        </header>

        <section class="world-panel" aria-labelledby="world-title">
            <div class="world-heading">
                <div>
                    <span class="hud-kicker">Current location</span>
                    <h1 id="world-title"><?= htmlspecialchars($player['map_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
                <span class="world-coordinate" id="world-coordinate" aria-live="polite"></span>
            </div>

            <div class="canvas-frame">
                <canvas id="game-canvas" width="800" height="600"
                        aria-label="<?= htmlspecialchars($player['map_name'], ENT_QUOTES, 'UTF-8') ?> game world">
                    Your browser does not support the HTML canvas.
                </canvas>
            </div>

            <p class="game-controls">
                <span>Move</span>
                <kbd>W</kbd><kbd>A</kbd><kbd>S</kbd><kbd>D</kbd>
                <span>or</span>
                <kbd>↑</kbd><kbd>←</kbd><kbd>↓</kbd><kbd>→</kbd>
                <span class="control-hint">Explore the village and its paths.</span>
            </p>
        </section>
    </main>

    <script id="game-data" type="application/json"><?= json_encode(
        $gameData,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?></script>
    <script src="game.js" defer></script>
</body>
</html>
