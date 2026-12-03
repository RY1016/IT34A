<?php
require __DIR__ . '/config/config.php';




// Ensure session_start(); is called (here or in config.php)
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
    exit;
}

$error = '';
$timeoutMessage = '';

if (isset($_GET['timeout'])) {
    $timeoutMessage = 'Your session has expired. Please log in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireCsrfToken();

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Invalid login credentials';
        logActivity(
            $pdo,
            null,
            $login,
            'login',
            'failure'
        );
    } else {
        $result = loginUser($pdo, $login, $password);

        if ($result === true) {
            logActivity(
                $pdo,
                $_SESSION['user_id'],
                $_SESSION['user_email'],
                'login',
                'success'
            );

            header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
            exit;
        } elseif ($result === 'active_session') {
            $error = 'This account is already logged in on another device';
        } else {
            $error = 'Invalid login credentials';
            logActivity(
                $pdo,
                null,
                $login,
                'login',
                'failure'
            );
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>

<body>
    <?php if ($timeoutMessage): ?>
        <p><?= htmlspecialchars($timeoutMessage) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <h1>User Login</h1>
    <form method="POST">

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken()) ?>">

        <label>User or email</label>
        <input type="text" name="login" required>

        <br>
        <label>Password</label>
        <input type="password" name="password" required>

        <br>
        <button type="submit"> Sign-In</button>
    </form>

    <hr>
    <a href="<?= BASE_URL ?>/app/auth/google-redirect.php"
       style="display:inline-block;padding:10px 16px;background:#4285F4;color:#fff;
              text-decoration:none;border-radius:4px;">
        Sign in with Google
    </a>

    <!-- Show error if Google login failed -->
    <?php if (($_GET['error'] ?? '') === 'oauth'): ?>
        <p style="color:red;">Google sign-in failed. Please try again.</p>
    <?php endif; ?>
</body>

</html>