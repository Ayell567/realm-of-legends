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
    $pdo->prepare(
        'INSERT IGNORE INTO player_progress (character_id, current_map_id, pos_x, pos_y)
         VALUES (:character_id, :map_id, 400, 320)'
    )->execute([
        'character_id' => (int) $existingCharacterId,
        'map_id' => $villageMapId,
    ]);
    $character = gameLoadPlayer($pdo, currentUserId());
}

$characterId = (int) $character['id'];
$level = (int) $character['level'];
$xp = (int) $character['xp'];
$xpTarget = max(100, $level * 100);
$prevLevelXp = max(0, ($level - 1) * 100);
$xpSpan = max(1, $xpTarget - $prevLevelXp);
$xpPercent = max(0, min(100, (int) round((($xp - $prevLevelXp) / $xpSpan) * 100)));

$hp = max(0, (int) $character['hp']);
$maxHp = max(1, (int) $character['max_hp']);
$hpPercent = max(0, min(100, (int) round(($hp / $maxHp) * 100)));

$mp = max(0, (int) ($character['mp'] ?? 60));
$maxMp = max(1, (int) ($character['max_mp'] ?? 60));
$mpPercent = max(0, min(100, (int) round(($mp / $maxMp) * 100)));

$attackBonus = (int) $character['attack'] - (int) $character['base_attack'];
$defenceBonus = (int) $character['defence'] - (int) $character['base_defence'];

$discoveries = gameLoadDiscoveries($pdo, $characterId);
$totalMaps = count(gameLoadAllMaps($pdo));
$companions = evolutionCompanions();
$companionKey = (string) ($character['active_companion'] ?: 'wisp');
$companionName = $companions[$companionKey]['name'] ?? 'Glow Wisp';
$classes = evolutionClasses();
$classIcon = $classes[$character['hero_class']]['icon'] ?? '🛡️';
$talentPoints = (int) ($character['talent_points_available'] ?? 0);
$highestRift = (int) ($character['highest_rift_floor'] ?? 0);
$username = $_SESSION['username'] ?? 'Adventurer';
$token = csrfToken();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Character Dashboard | Realm of Legends</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=<?= @filemtime(__DIR__ . '/../css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="../css/auth.css?v=<?= @filemtime(__DIR__ . '/../css/auth.css') ?: 1 ?>">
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
                    <p class="dashboard-subtitle">
                        <?= e($character['active_title'] ?? 'Adventurer') ?> · <?= e($classIcon) ?> <?= e($character['class_name']) ?>
                    </p>
                </div>
                <span class="location-badge">📍 <?= e($character['map_name']) ?></span>
            </div>

            <div class="dashboard-bars dashboard-bars-3">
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
                        <span>Mana</span>
                        <strong><?= $mp ?> / <?= $maxMp ?> MP</strong>
                    </div>
                    <div class="stat-meter-track">
                        <span class="stat-meter-fill is-mp" style="width: <?= $mpPercent ?>%"></span>
                    </div>
                </div>
                <div class="stat-meter">
                    <div class="stat-meter-labels">
                        <span>Experience (Lv. <?= $level ?>)</span>
                        <strong><?= $xp ?> / <?= $xpTarget ?> XP</strong>
                    </div>
                    <div class="stat-meter-track">
                        <span class="stat-meter-fill is-xp" style="width: <?= $xpPercent ?>%"></span>
                    </div>
                </div>
            </div>

            <div class="starting-stats" aria-label="Character stats">
                <span>Level <?= $level ?></span>
                <span><?= (int) $character['attack'] ?> Attack<?= $attackBonus > 0 ? ' (+' . $attackBonus . ')' : '' ?></span>
                <span><?= (int) $character['defence'] ?> Defence<?= $defenceBonus > 0 ? ' (+' . $defenceBonus . ')' : '' ?></span>
                <span><?= (int) $character['gold'] ?> Gold</span>
                <span>Pet: <?= e($companionName) ?></span>
                <span>Maps: <?= count($discoveries) ?>/<?= $totalMaps ?></span>
                <span>Rift Floor: <?= $highestRift ?></span>
                <?php if ($talentPoints > 0): ?>
                    <span class="stat-highlight">★ <?= $talentPoints ?> Talent Pt<?= $talentPoints === 1 ? '' : 's' ?> Available</span>
                <?php endif; ?>
            </div>

            <div class="dashboard-actions">
                <a class="auth-submit dashboard-primary" href="../game/index.php">Enter World</a>
                <a class="auth-secondary dashboard-link-btn" href="../leaderboard.php">Hall of Legends</a>
                <a class="auth-secondary dashboard-link-btn" href="../change_password.php">Change Password</a>
                <form method="post" action="../logout.php" class="logout-form" id="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                    <button class="auth-secondary" type="submit" id="logout-trigger-btn">Log out</button>
                </form>
            </div>
        </section>
    </main>

    <div class="confirm-modal" id="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title" hidden>
        <div class="confirm-modal-card">
            <p class="eyebrow"><span></span> Confirm action</p>
            <h2 id="logout-modal-title">Log out of your account?</h2>
            <p class="confirm-modal-text">
                You are signed in as <strong><?= e($username) ?></strong>. Your character progress is already saved, and you can log back in anytime.
            </p>
            <div class="confirm-modal-actions">
                <button class="auth-secondary" type="button" id="logout-cancel-btn">Cancel</button>
                <button class="auth-danger" type="button" id="logout-confirm-btn">Yes, Log out</button>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const logoutForm = document.getElementById('logout-form');
            const triggerBtn = document.getElementById('logout-trigger-btn');
            const modal = document.getElementById('logout-modal');
            const cancelBtn = document.getElementById('logout-cancel-btn');
            const confirmBtn = document.getElementById('logout-confirm-btn');

            if (!logoutForm || !modal || !cancelBtn || !confirmBtn) {
                return;
            }

            let confirmed = false;

            const closeModal = () => {
                modal.hidden = true;
                if (triggerBtn) {
                    triggerBtn.focus();
                }
            };

            logoutForm.addEventListener('submit', (event) => {
                if (confirmed) {
                    return;
                }
                event.preventDefault();
                modal.hidden = false;
                cancelBtn.focus();
            });

            cancelBtn.addEventListener('click', closeModal);

            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.hidden) {
                    closeModal();
                }
            });

            confirmBtn.addEventListener('click', () => {
                confirmed = true;
                confirmBtn.disabled = true;
                logoutForm.submit();
            });
        })();
    </script>
</body>
</html>
