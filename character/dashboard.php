<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/game_repository.php';
requireLogin();

$character = gameLoadPlayer($pdo, currentUserId());

if (!$character) {
    $rawCharacterStatement = $pdo->prepare(
        'SELECT id FROM characters WHERE user_id = :user_id LIMIT 1'
    );
    $rawCharacterStatement->execute(['user_id' => currentUserId()]);
    $existingCharacterId = $rawCharacterStatement->fetchColumn();

    if (!$existingCharacterId) {
        header('Location: create.php');
        exit;
    }

    $villageMapId = gameMapIdByName($pdo, 'Emerald Village') ?? 1;
    $repairProgress = $pdo->prepare(
        'INSERT IGNORE INTO player_progress (character_id, current_map_id, pos_x, pos_y)
         VALUES (:character_id, :map_id, 400, 320)'
    );
    $repairProgress->execute([
        'character_id' => (int) $existingCharacterId,
        'map_id' => $villageMapId,
    ]);
    $character = gameLoadPlayer($pdo, currentUserId());
}

$level = (int) $character['level'];
$xp = (int) $character['xp'];
$xpTarget = max(100, $level * 100);
$prevLevelXp = max(0, ($level - 1) * 100);
$xpSpan = max(1, $xpTarget - $prevLevelXp);
$xpPercent = max(0, min(100, (int) round((($xp - $prevLevelXp) / $xpSpan) * 100)));

$hp = max(0, (int) $character['hp']);
$maxHp = max(1, (int) $character['max_hp']);
$hpPercent = max(0, min(100, (int) round(($hp / $maxHp) * 100)));

$attackBonus = (int) $character['attack'] - (int) $character['base_attack'];
$defenceBonus = (int) $character['defence'] - (int) $character['base_defence'];
$username = $_SESSION['username'] ?? 'Adventurer';
$token = csrfToken();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Character Dashboard | Realm of Legends</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/auth.css">
</head>
<body>
    <main class="auth-page dashboard-page">
        <a class="auth-brand" href="../index.php">
            <span class="brand-mark" aria-hidden="true">R</span>
            Realm <strong>of Legends</strong>
        </a>

        <section class="auth-card dashboard-card" aria-labelledby="dashboard-title">
            <div class="dashboard-header">
                <div>
                    <p class="eyebrow"><span></span> Welcome, <?= e($username) ?></p>
                    <h1 id="dashboard-title"><?= e($character['name']) ?></h1>
                </div>
                <span class="location-badge">📍 <?= e($character['map_name']) ?></span>
            </div>

            <div class="dashboard-bars">
                <div class="stat-meter">
                    <div class="stat-meter-labels">
                        <span>Health</span>
                        <strong><?= $hp ?> / <?= $maxHp ?> HP</strong>
                    </div>
                    <div class="stat-meter-track">
                        <span class="stat-meter-fill is-hp" style="width: <?= $hpPercent ?>%"></span>
                    </div>
                </div>
                <div class="stat-meter">
                    <div class="stat-meter-labels">
                        <span>Experience (Level <?= $level ?>)</span>
                        <strong><?= $xp ?> / <?= $xpTarget ?> XP</strong>
                    </div>
                    <div class="stat-meter-track">
                        <span class="stat-meter-fill is-xp" style="width: <?= $xpPercent ?>%"></span>
                    </div>
                </div>
            </div>

            <div class="starting-stats" aria-label="Character stats">
                <span>Level <?= $level ?></span>
                <span>
                    <?= (int) $character['attack'] ?> Attack
                    <?= $attackBonus > 0 ? '(+' . $attackBonus . ' gear)' : '' ?>
                </span>
                <span>
                    <?= (int) $character['defence'] ?> Defence
                    <?= $defenceBonus > 0 ? '(+' . $defenceBonus . ' gear)' : '' ?>
                </span>
                <span><?= (int) $character['gold'] ?> Gold</span>
                <?php if (!empty($character['dark_ruins_unlocked'])): ?>
                    <span>Dark Ruins Unlocked</span>
                <?php endif; ?>
                <?php if (!empty($character['ashen_citadel_unlocked'])): ?>
                    <span>Ashen Citadel Unlocked</span>
                <?php endif; ?>
            </div>

            <div class="dashboard-actions">
                <a class="auth-submit dashboard-primary" href="../game/index.php">Enter World</a>
                <form method="post" action="../logout.php" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                    <button class="auth-secondary" type="submit">Log out</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
