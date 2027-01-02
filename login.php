<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$errors = [];
$identifier = '';
$success = $_SESSION['registration_success'] ?? ($_SESSION['password_reset_success'] ?? '');
unset($_SESSION['registration_success'], $_SESSION['password_reset_success']);

if (isLoggedIn()) {
    header('Location: character/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please submit the form again.';
    } elseif ($identifier === '' || $password === '') {
        $errors[] = 'Enter your username or email and password.';
    } else {
        try {
            $statement = $pdo->prepare(
                'SELECT id, username, password, role FROM users
                 WHERE username = :username OR email = :email
                 LIMIT 1'
            );
            $statement->execute([
                'username' => $identifier,
                'email' => $identifier,
            ]);
            $user = $statement->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Invalid username, email, or password.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                unset($_SESSION['csrf_token']);

                $characterStatement = $pdo->prepare(
                    'SELECT id FROM characters WHERE user_id = :user_id LIMIT 1'
                );
                $characterStatement->execute(['user_id' => $user['id']]);

                if ($characterStatement->fetch()) {
                    header('Location: character/dashboard.php');
                } else {
                    header('Location: character/create.php');
                }
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Login database error: ' . $exception->getMessage());
            $errors[] = 'A database error occurred while signing in. Please try again later.';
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
    <title>Login | Realm of Legends</title>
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

        <section class="auth-card" aria-labelledby="login-title">
            <p class="eyebrow"><span></span> Return to the realm</p>
            <h1 id="login-title">Welcome back</h1>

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

            <form method="post" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

                <label for="identifier">Username or email</label>
                <input id="identifier" name="identifier" type="text" autocomplete="username"
                       value="<?= e($identifier) ?>" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>

                <div class="auth-inline-row">
                    <a class="auth-inline-link" href="reset_password.php">Forgot password?</a>
                </div>

                <button class="auth-submit" type="submit">Enter realm</button>
            </form>

            <p class="auth-switch">New adventurer? <a href="register.php">Create an account</a></p>
        </section>
    </main>
</body>
</html>
