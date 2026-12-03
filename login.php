<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $pass = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login=?");
    $stmt->execute([$login]);
    $u = $stmt->fetch();
    if (!$u) $error = "Пользователь не найден";
    elseif ($u['is_banned']) $error = "Аккаунт заблокирован";
    elseif (!password_verify($pass, $u['password'])) $error = "Неверный пароль";
    else {
        $_SESSION['user'] = $u['login'];
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход — infowik</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav><button class="theme-toggle" onclick="toggleTheme()">🌓</button></nav>
</header>
<main>
    <h2>🔑 Вход</h2>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
        <label>Логин:</label><input type="text" name="login" required>
        <label>Пароль:</label><input type="password" name="password" required>
        <button type="submit">Войти</button>
    </form>
    <p style="margin-top:15px"><a href="register.php">Нет аккаунта? Регистрация</a></p>
</main>
<script src="script.js"></script>
</body>
</html>