<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/game_repository.php';
requireLogin();

$errors = [];
$characterName = '';
$selectedClass = 'knight';
$classes = evolutionClasses();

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
    $selectedClass = (string) ($_POST['hero_class'] ?? 'knight');
    if (!isset($classes[$selectedClass])) {
        $selectedClass = 'knight';
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please submit the form again.';
    } elseif ($characterName === '' || mb_strlen($characterName) < 2 || mb_strlen($characterName) > 50) {
        $errors[] = 'Character name must be between 2 and 50 characters.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $classDef = $classes[$selectedClass];
            $startMaxHp = (int) round(100 * (float) $classDef['hpMultiplier']);
            $startMaxMp = (int) round(55 * (float) $classDef['mpMultiplier']);
            $villageMapId = gameMapIdByName($pdo, 'Emerald Village') ?? 1;

            $characterStatement = $pdo->prepare(
                'INSERT INTO characters
                    (user_id, name, hero_class, level, xp, xp_to_next_level, hp, max_hp, mp, max_mp, attack, defence, gold, active_companion, active_title)
                 VALUES
                    (:user_id, :name, :hero_class, 1, 0, 100, :hp, 100, :mp, :max_mp, 10, 5, 50, "wisp", "Adventurer")'
            );
            $characterStatement->execute([
                'user_id' => currentUserId(),
                'name' => $characterName,
                'hero_class' => $selectedClass,
                'hp' => $startMaxHp,
                'mp' => $startMaxMp,
                'max_mp' => $startMaxMp,
            ]);
            $characterId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO player_progress (character_id, current_map_id, pos_x, pos_y)
                 VALUES (:character_id, :map_id, 400, 320)'
            )->execute([
                'character_id' => $characterId,
                'map_id' => $villageMapId,
            ]);

            $pdo->prepare(
                'INSERT IGNORE INTO character_companions (character_id, companion_key) VALUES (:cid, "wisp")'
            )->execute(['cid' => $characterId]);

            gameRecordDiscovery($pdo, $characterId, $villageMapId);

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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=<?= @filemtime(__DIR__ . '/../css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="../css/auth.css?v=<?= @filemtime(__DIR__ . '/../css/auth.css') ?: 1 ?>">
</head>
<body>
    <main class="auth-page">
        <a class="auth-brand" href="../index.php">
            <span class="brand-mark" aria-hidden="true">R</span>
            Realm <strong>of Legends</strong>
        </a>

        <section class="auth-card create-card" aria-labelledby="character-title">
            <p class="eyebrow"><span></span> New hero</p>
            <h1 id="character-title">Forge your hero</h1>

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
                       value="<?= e($characterName) ?>" placeholder="Enter hero name..." required>

                <label>Choose your class</label>
                <div class="class-grid" role="radiogroup" aria-label="Hero classes">
                    <?php foreach ($classes as $key => $class): ?>
                        <label class="class-option">
                            <input type="radio" name="hero_class" value="<?= e($key) ?>"
                                   <?= $selectedClass === $key ? 'checked' : '' ?>>
                            <div class="class-option-body">
                                <div class="class-option-head">
                                    <span class="class-icon" aria-hidden="true"><?= e($class['icon']) ?></span>
                                    <strong><?= e($class['name']) ?></strong>
                                </div>
                                <p class="class-tagline"><?= e($class['tagline']) ?></p>
                                <div class="class-skills">
                                    <?php foreach ($class['skills'] as $sk): ?>
                                        <span><?= e($sk['name']) ?> (<?= (int) $sk['mpCost'] ?> MP)</span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="starting-stats" aria-label="Starting bonuses">
                    <span>Level 1</span>
                    <span>50 Gold</span>
                    <span>2 Health Potions</span>
                    <span>Glow Wisp Companion</span>
                </div>

                <button class="auth-submit" type="submit">Begin Adventure</button>
            </form>
        </section>
    </main>
</body>
</html>
