<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$errors = [];
$username = '';
$email = '';

if (isLoggedIn()) {
    header('Location: character/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please submit the form again.';
    } else {
        if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
    }

    if (!$errors) {
        try {
            $statement = $pdo->prepare(
                'SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1'
            );
            $statement->execute([
                'username' => $username,
                'email' => $email,
            ]);

            if ($statement->fetch()) {
                $errors[] = 'That username or email is already registered.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO users (username, email, password, role)
                     VALUES (:username, :email, :password, :role)'
                );
                $insert->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => 'player',
                ]);

                $_SESSION['registration_success'] = 'Account created successfully. You can now log in.';
                header('Location: login.php');
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Registration database error: ' . $exception->getMessage());
            $errors[] = 'Registration failed. Please try again.';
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
    <title>Create Account | Realm of Legends</title>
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

        <section class="auth-card" aria-labelledby="register-title">
            <p class="eyebrow"><span></span> Begin your journey</p>
            <h1 id="register-title">Create account</h1>

            <?php if ($errors): ?>
                <div class="form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

                <label for="username">Username</label>
                <input id="username" name="username" type="text" minlength="3" maxlength="50"
                       autocomplete="username" value="<?= e($username) ?>" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="100"
                       autocomplete="email" value="<?= e($email) ?>" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" minlength="8"
                       autocomplete="new-password" required>

                <label for="confirm_password">Confirm password</label>
                <input id="confirm_password" name="confirm_password" type="password" minlength="8"
                       autocomplete="new-password" required>

                <button class="auth-submit" type="submit">Create account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
        </section>
    </main>
</body>
</html>
