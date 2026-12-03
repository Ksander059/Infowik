<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $pass = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user'] = $user['login'];
        header("Location: index.php");
        exit;
    }
    $error = "Неверный логин или пароль";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Вход — WikiSite</title><link rel="stylesheet" href="style.css"></head>
<body>
    <header><h1><a href="index.php">Wiki<span>Site</span></a></h1></header>
    <main>
        <h2>🔑 Вход</h2>
        <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <label>Логин:</label><input type="text" name="login" required>
            <label>Пароль:</label><input type="password" name="password" required>
            <button type="submit">Войти</button>
        </form>
        <p style="margin-top:15px"><a href="register.php">Нет аккаунта? Зарегистрироваться</a></p>
    </main>
</body></html>