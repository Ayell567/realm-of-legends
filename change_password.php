<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireLogin('login.php');

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please submit the form again.';
    } elseif ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $errors[] = 'Please fill in all password fields.';
    } elseif (strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match.';
    } else {
        try {
            $statement = $pdo->prepare(
                'SELECT id, password FROM users WHERE id = :id LIMIT 1'
            );
            $statement->execute(['id' => currentUserId()]);
            $user = $statement->fetch();

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                $errors[] = 'Your current password is incorrect.';
            } elseif (password_verify($newPassword, $user['password'])) {
                $errors[] = 'Your new password must be different from your current password.';
            } else {
                $updateStatement = $pdo->prepare(
                    'UPDATE users SET password = :password WHERE id = :id'
                );
                $updateStatement->execute([
                    'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => (int) $user['id'],
                ]);

                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                $success = 'Your password has been updated successfully.';
            }
        } catch (PDOException $exception) {
            error_log('Change password database error: ' . $exception->getMessage());
            $errors[] = 'A database error occurred while updating your password. Please try again later.';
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
    <title>Change Password | Realm of Legends</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= @filemtime(__DIR__ . '/css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="css/auth.css?v=<?= @filemtime(__DIR__ . '/css/auth.css') ?: 1 ?>">
</head>
<body>
    <main class="auth-page">
        <a class="auth-brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">R</span>
            Realm <strong>of Legends</strong>
        </a>

        <section class="auth-card" aria-labelledby="change-password-title">
            <p class="eyebrow"><span></span> Account security</p>
            <h1 id="change-password-title">Change password</h1>

            <?php if ($success): ?>
                <div class="form-success" role="status">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="change_password.php">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password"
                       autocomplete="current-password" required>

                <label for="new_password">New password</label>
                <input id="new_password" name="new_password" type="password"
                       autocomplete="new-password" minlength="8" required>

                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" name="confirm_password" type="password"
                       autocomplete="new-password" minlength="8" required>

                <button class="auth-submit" type="submit">Update password</button>
            </form>

            <p class="auth-switch"><a href="character/dashboard.php">Back to dashboard</a></p>
        </section>
    </main>
</body>
</html>
