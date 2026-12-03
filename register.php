<?php
require 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $pass = $_POST['password'];
    $pass2 = $_POST['password2'];
    $captcha_ans = (int)($_POST['captcha_ans'] ?? -999);
    $captcha_real = (int)($_SESSION['captcha_ans'] ?? -1);

    if (strlen($login) < 3) $error = "Логин минимум 3 символа";
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) $error = "Логин: только латиница, цифры и _";
    elseif (strlen($pass) < 6) $error = "Пароль минимум 6 символов";
    elseif ($pass !== $pass2) $error = "Пароли не совпадают";
    elseif ($captcha_ans !== $captcha_real) $error = "Неверный ответ на капчу";
    else {
        $stmt = $pdo->prepare("SELECT 1 FROM users WHERE login=?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $error = "Такой логин уже занят";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $avatar_path = null;

            // Загрузка аватарки
            if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                    $newName = 'av_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                    $dest = __DIR__ . '/uploads/avatars/' . $newName;
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                        $avatar_path = 'uploads/avatars/' . $newName;
                    }
                }
            }

            // Первый пользователь = админ
            $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $is_admin = $totalUsers == 0 ? 1 : 0;

            $stmt = $pdo->prepare("INSERT INTO users (login, password, avatar, is_admin) VALUES (?, ?, ?, ?)");
            $stmt->execute([$login, $hash, $avatar_path, $is_admin]);
            $_SESSION['user'] = $login;
            header("Location: index.php");
            exit;
        }
    }
}

// Генерируем капчу
$a = rand(1, 10);
$b = rand(1, 10);
$_SESSION['captcha_ans'] = $a + $b;
$captcha_q = "$a + $b = ?";
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация — infowik</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav><button class="theme-toggle" onclick="toggleTheme()">🌓</button></nav>
</header>
<main>
    <h2>📝 Регистрация</h2>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Логин (латиница, цифры, _, 3+ символов):</label>
        <input type="text" name="login" required>
        <label>Пароль (6+ символов):</label>
        <input type="password" name="password" required>
        <label>Повторите пароль:</label>
        <input type="password" name="password2" required>
        <label>Аватарка (jpg/png, необязательно):</label>
        <input type="file" name="avatar" accept="image/*">
        <label>🔒 Капча: <?= $captcha_q ?></label>
        <input type="number" name="captcha_ans" required>
        <button type="submit">Зарегистрироваться</button>
    </form>
    <p style="margin-top:15px"><a href="login.php">Уже есть аккаунт? Войти</a></p>
</main>
<script src="script.js"></script>
</body>
</html>