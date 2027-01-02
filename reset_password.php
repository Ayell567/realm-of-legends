<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    header('Location: change_password.php');
    exit;
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please submit the form again.';
    } else {
        if ($username === '' || $email === '') {
            $errors[] = 'Enter both your username and registered email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid registered email address.';
        }

        if (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }

        if (!$errors) {
            try {
                $statement = $pdo->prepare(
                    'SELECT id FROM users
                     WHERE username = :username AND LOWER(email) = LOWER(:email)
                     LIMIT 1'
                );
                $statement->execute([
                    'username' => $username,
                    'email' => $email,
                ]);
                $user = $statement->fetch();

                if (!$user) {
                    $errors[] = 'Username and email do not match any registered account.';
                } else {
                    $updateStatement = $pdo->prepare(
                        'UPDATE users SET password = :password WHERE id = :id'
                    );
                    $updateStatement->execute([
                        'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                        'id' => (int) $user['id'],
                    ]);

                    unset($_SESSION['csrf_token']);
                    $_SESSION['password_reset_success'] = 'Password updated successfully. You can now log in with your new password.';
                    header('Location: login.php');
                    exit;
                }
            } catch (PDOException $exception) {
                error_log('Reset password database error: ' . $exception->getMessage());
                $errors[] = 'A database error occurred while resetting your password. Please try again later.';
            }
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
    <title>Reset Password | Realm of Legends</title>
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

        <section class="auth-card" aria-labelledby="reset-password-title">
            <p class="eyebrow"><span></span> Account recovery</p>
            <h1 id="reset-password-title">Reset password</h1>
            <p class="auth-note">Verify your username and registered email address to set a new password.</p>

            <?php if ($errors): ?>
                <div class="form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="reset_password.php">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

                <label for="username">Username</label>
                <input id="username" name="username" type="text" autocomplete="username"
                       value="<?= e($username) ?>" required>

                <label for="email">Registered email</label>
                <input id="email" name="email" type="email" autocomplete="email"
                       value="<?= e($email) ?>" required>

                <label for="new_password">New password</label>
                <input id="new_password" name="new_password" type="password"
                       autocomplete="new-password" minlength="8" required>

                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" name="confirm_password" type="password"
                       autocomplete="new-password" minlength="8" required>

                <button class="auth-submit" type="submit">Reset password</button>
            </form>

            <p class="auth-switch">Remembered your password? <a href="login.php">Back to login</a></p>
        </section>
    </main>
</body>
</html>
