<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $pass = $_POST['password'];
    $pass2 = $_POST['password2'];
    
    if (strlen($login) < 3) $error = "Логин минимум 3 символа";
    elseif (strlen($pass) < 6) $error = "Пароль минимум 6 символов";
    elseif ($pass !== $pass2) $error = "Пароли не совпадают";
    else {
        $stmt = $pdo->prepare("SELECT 1 FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $error = "Такой логин уже занят";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (login, password) VALUES (?, ?)");
            $stmt->execute([$login, $hash]);
            $_SESSION['user'] = $login;
            header("Location: index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Регистрация — WikiSite</title><link rel="stylesheet" href="style.css"></head>
<body>
    <header><h1><a href="index.php">Wiki<span>Site</span></a></h1></header>
    <main>
        <h2>📝 Регистрация</h2>
        <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <label>Логин:</label><input type="text" name="login" required>
            <label>Пароль:</label><input type="password" name="password" required>
            <label>Повторите пароль:</label><input type="password" name="password2" required>
            <button type="submit">Зарегистрироваться</button>
        </form>
    </main>
</body></html>