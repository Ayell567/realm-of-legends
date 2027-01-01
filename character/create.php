<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$errors = [];
$characterName = '';

try {
    $existingStatement = $pdo->prepare(
        'SELECT id FROM characters WHERE user_id = :user_id LIMIT 1'
    );
    $existingStatement->execute(['user_id' => $_SESSION['user_id']]);

    if ($existingStatement->fetch()) {
        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $exception) {
    $errors[] = 'Could not load character data.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $characterName = trim($_POST['character_name'] ?? '');

    if ($characterName === '' || strlen($characterName) < 2 || strlen($characterName) > 50) {
        $errors[] = 'Character name must be between 2 and 50 characters.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $characterStatement = $pdo->prepare(
                'INSERT INTO characters
                    (user_id, name, level, xp, xp_to_next_level, hp, max_hp, attack, defence, gold)
                 VALUES
                    (:user_id, :name, 1, 0, 100, 100, 100, 10, 5, 50)'
            );
            $characterStatement->execute([
                'user_id' => $_SESSION['user_id'],
                'name' => $characterName,
            ]);
            $characterId = (int) $pdo->lastInsertId();

            $progressStatement = $pdo->prepare(
                'INSERT INTO player_progress
                    (character_id, current_map_id, pos_x, pos_y)
                 VALUES
                    (:character_id, 1, 400, 320)'
            );
            $progressStatement->execute(['character_id' => $characterId]);

            $inventoryStatement = $pdo->prepare(
                'INSERT INTO inventory
                    (character_id, item_id, quantity, is_equipped)
                 VALUES
                    (:character_id, 1, 2, 0)'
            );
            $inventoryStatement->execute(['character_id' => $characterId]);

            $pdo->commit();
            header('Location: dashboard.php');
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Character creation failed. Please try again.';
        }
    }
}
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
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="create.php">
                <label for="character_name">Character name</label>
                <input id="character_name" name="character_name" type="text"
                       minlength="2" maxlength="50"
                       value="<?= htmlspecialchars($characterName, ENT_QUOTES, 'UTF-8') ?>" required>

                <div class="starting-stats" aria-label="Starting character stats">
                    <span>Level 1</span>
                    <span>100 HP</span>
                    <span>10 Attack</span>
                    <span>5 Defence</span>
                </div>

                <button class="auth-submit" type="submit">Create character</button>
            </form>
        </section>
    </main>
</body>
</html>
