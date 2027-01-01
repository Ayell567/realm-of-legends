<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$character = null;
$statement = $pdo->prepare(
    'SELECT id, name, level, xp, hp, max_hp, attack, defence, gold
     FROM characters
     WHERE user_id = :user_id
     LIMIT 1'
);
$statement->execute(['user_id' => $_SESSION['user_id']]);
$character = $statement->fetch();

if (!$character) {
    header('Location: create.php');
    exit;
}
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
            <p class="eyebrow"><span></span> Welcome, <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></p>
            <h1 id="dashboard-title"><?= htmlspecialchars($character['name'], ENT_QUOTES, 'UTF-8') ?></h1>

            <div class="starting-stats" aria-label="Character stats">
                <span>Level <?= (int) $character['level'] ?></span>
                <span><?= (int) $character['hp'] ?>/<?= (int) $character['max_hp'] ?> HP</span>
                <span><?= (int) $character['attack'] ?> Attack</span>
                <span><?= (int) $character['defence'] ?> Defence</span>
                <span><?= (int) $character['gold'] ?> Gold</span>
            </div>

            <a class="auth-submit dashboard-action" href="../game/index.php">Enter World</a>
            <a class="auth-submit dashboard-action" href="../logout.php">Log out</a>
        </section>
    </main>
</body>
</html>
