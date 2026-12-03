<?php
require 'config.php';
$user = currentUser();
if (!$user) { header("Location: login.php"); exit; }

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = trim($_POST['bio'] ?? '');
    $new_pass = trim($_POST['new_password'] ?? '');
    $avatar_path = $user['avatar'];

    if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $newName = 'av_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $dest = __DIR__ . '/uploads/avatars/' . $newName;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                if ($avatar_path && file_exists(__DIR__.'/'.$avatar_path)) @unlink(__DIR__.'/'.$avatar_path);
                $avatar_path = 'uploads/avatars/' . $newName;
            }
        }
    }

    if ($new_pass && strlen($new_pass) < 6) {
        $error = "Пароль минимум 6 символов";
    } else {
        if ($new_pass) {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET bio=?, avatar=?, password=? WHERE id=?");
            $stmt->execute([$bio, $avatar_path, $hash, $user['id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET bio=?, avatar=? WHERE id=?");
            $stmt->execute([$bio, $avatar_path, $user['id']]);
        }
        $success = "Профиль обновлён!";
        $user = currentUser();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Настройки — infowik</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav>
        <button class="theme-toggle" onclick="toggleTheme()">🌓</button>
        <a href="profile.php?user=<?= e($user['login']) ?>">← Профиль</a>
    </nav>
</header>
<main>
    <h2>⚙️ Настройки профиля</h2>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="flash"><?= e($success) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Текущая аватарка:</label>
        <p><img src="<?= $user['avatar'] ? e($user['avatar']) : 'https://via.placeholder.com/100' ?>" style="width:80px;border-radius:50%"></p>
        <label>Новая аватарка (jpg/png):</label>
        <input type="file" name="avatar" accept="image/*">
        <label>О себе:</label>
        <textarea name="bio" placeholder="Расскажите о себе..."><?= e($user['bio'] ?? '') ?></textarea>
        <label>Новый пароль (оставьте пустым, чтобы не менять):</label>
        <input type="password" name="new_password">
        <button type="submit">Сохранить</button>
    </form>
</main>
<script src="script.js"></script>
</body>
</html>