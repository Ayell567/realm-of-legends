<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/game_repository.php';
requireLogin();

$errors = [];
$characterName = '';

try {
    $existingStatement = $pdo->prepare(
        'SELECT id FROM characters WHERE user_id = :user_id LIMIT 1'
    );
    $existingStatement->execute(['user_id' => currentUserId()]);

    if ($existingStatement->fetch()) {
        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $exception) {
    error_log('Character check failed: ' . $exception->getMessage());
    $errors[] = 'Could not load character data.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $characterName = trim($_POST['character_name'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please submit the form again.';
    } elseif ($characterName === '' || mb_strlen($characterName) < 2 || mb_strlen($characterName) > 50) {
        $errors[] = 'Character name must be between 2 and 50 characters.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $villageMapId = gameMapIdByName($pdo, 'Emerald Village') ?? 1;

            $characterStatement = $pdo->prepare(
                'INSERT INTO characters
                    (user_id, name, level, xp, xp_to_next_level, hp, max_hp, attack, defence, gold)
                 VALUES
                    (:user_id, :name, 1, 0, 100, 100, 100, 10, 5, 50)'
            );
            $characterStatement->execute([
                'user_id' => currentUserId(),
                'name' => $characterName,
            ]);
            $characterId = (int) $pdo->lastInsertId();

            $progressStatement = $pdo->prepare(
                'INSERT INTO player_progress
                    (character_id, current_map_id, pos_x, pos_y)
                 VALUES
                    (:character_id, :map_id, 400, 320)'
            );
            $progressStatement->execute([
                'character_id' => $characterId,
                'map_id' => $villageMapId,
            ]);

            $potionStatement = $pdo->prepare(
                'SELECT id FROM items WHERE name = :item_name LIMIT 1'
            );
            $potionStatement->execute(['item_name' => 'Health Potion']);
            $potionId = $potionStatement->fetchColumn();

            if ($potionId) {
                gameGrantInventoryItem($pdo, $characterId, (int) $potionId, 2);
            }

            $pdo->commit();
            header('Location: dashboard.php');
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Character creation failed: ' . $exception->getMessage());
            $errors[] = 'Character creation failed. Please try again.';
        }
    }
}

$token = csrfToken();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Character | Realm of Legends</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/auth.css">
</head>
<body>
    <main class="auth-page">
        <a class="auth-brand" href="../index.php">
            <span class="brand-mark" aria-hidden="true">R</span>
            Realm <strong>of Legends</strong>
        </a>

        <section class="auth-card" aria-labelledby="character-title">
            <p class="eyebrow"><span></span> New hero</p>
            <h1 id="character-title">Name your hero</h1>

            <?php if ($errors): ?>
                <div class="form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="create.php">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

                <label for="character_name">Character name</label>
                <input id="character_name" name="character_name" type="text"
                       minlength="2" maxlength="50"
                       value="<?= e($characterName) ?>" required>

                <div class="starting-stats" aria-label="Starting character stats">
                    <span>Level 1</span>
                    <span>100 HP</span>
                    <span>10 Attack</span>
                    <span>5 Defence</span>
                    <span>50 Gold</span>
                    <span>2 Health Potions</span>
                </div>

                <button class="auth-submit" type="submit">Create character</button>
            </form>
        </section>
    </main>
</body>
</html>
