<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$errors = [];
$success = '';
$username = '';
$email = '';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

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
                    'INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)'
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
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account | Realm of Legends</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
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
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" minlength="3" maxlength="50"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="100"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" minlength="8" required>

                <label for="confirm_password">Confirm password</label>
                <input id="confirm_password" name="confirm_password" type="password" minlength="8" required>

                <button class="auth-submit" type="submit">Create account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
        </section>
    </main>
</body>
</html>
