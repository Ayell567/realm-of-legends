<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/game_repository.php';

$classes = evolutionClasses();
$loggedUserId = currentUserId();

$sql = 'SELECT c.id, c.user_id, c.name, c.hero_class, c.active_title, c.level, c.xp,
               c.highest_rift_floor,
               (SELECT COUNT(*) FROM player_discoveries pd WHERE pd.character_id = c.id) AS maps_discovered,
               (SELECT COUNT(DISTINCT bl.monster_id) FROM battle_logs bl
                WHERE bl.character_id = c.id AND bl.result = "victory"
                  AND bl.monster_id IN (2, 3, 6, 9, 16, 22, 26, 30, 34, 40)) AS bosses_slain,
               (SELECT COUNT(*) FROM character_achievements ca WHERE ca.character_id = c.id) AS achievements_count
        FROM characters c
        INNER JOIN users u ON u.id = c.user_id
        ORDER BY c.highest_rift_floor DESC, c.level DESC, c.xp DESC
        LIMIT 25';

$rows = $pdo->query($sql)->fetchAll();
$totalAchievements = count(evolutionAchievements());
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hall of Legends | Realm of Legends</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <main class="auth-page leaderboard-page">
        <a class="auth-brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">R</span>
            Realm <strong>of Legends</strong>
        </a>

        <section class="auth-card leaderboard-card" aria-labelledby="leaderboard-title">
            <div class="dashboard-header">
                <div>
                    <p class="eyebrow"><span></span> Hall of Legends</p>
                    <h1 id="leaderboard-title">Greatest Heroes</h1>
                </div>
                <div class="leaderboard-nav-actions">
                    <?php if (isLoggedIn()): ?>
                        <a class="auth-secondary dashboard-link-btn" href="character/dashboard.php">Dashboard</a>
                        <a class="auth-submit dashboard-primary" href="game/index.php">Play World</a>
                    <?php else: ?>
                        <a class="auth-submit dashboard-primary" href="login.php">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="leaderboard-table-wrap">
                <table class="leaderboard-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Hero</th>
                            <th>Class</th>
                            <th>Lv.</th>
                            <th>Rift Floor</th>
                            <th>Realms</th>
                            <th>Bosses</th>
                            <th>Feats</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="8" class="leaderboard-empty">No heroes have entered the realm yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $row):
                                $rank = $index + 1;
                                $isSelf = ($loggedUserId > 0 && (int) $row['user_id'] === $loggedUserId);
                                $cKey = (string) ($row['hero_class'] ?? 'knight');
                                $cInfo = $classes[$cKey] ?? $classes['knight'];
                            ?>
                                <tr class="<?= $isSelf ? 'is-self' : '' ?>">
                                    <td class="lb-rank"><?= $rank <= 3 ? ['🥇', '🥈', '🥉'][$rank - 1] : $rank ?></td>
                                    <td>
                                        <strong><?= e($row['name']) ?></strong>
                                        <small class="lb-title"><?= e($row['active_title'] ?: 'Adventurer') ?></small>
                                    </td>
                                    <td><?= e($cInfo['icon']) ?> <?= e($cInfo['name']) ?></td>
                                    <td><?= (int) $row['level'] ?></td>
                                    <td><strong><?= (int) $row['highest_rift_floor'] ?></strong></td>
                                    <td><?= (int) $row['maps_discovered'] ?>/54</td>
                                    <td><?= (int) $row['bosses_slain'] ?>/10</td>
                                    <td><?= (int) $row['achievements_count'] ?>/<?= $totalAchievements ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
