<?php
require 'config.php';
$user = currentUser();
if (!$user) { header("Location: login.php"); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$error = '';
$success = '';

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id=? AND author=?");
    $stmt->execute([$id, $user['login']]);
    $a = $stmt->fetch();
    if (!$a) { header("Location: index.php"); exit; }
} else {
    $a = ['title'=>'', 'content'=>'', 'category_id'=>null, 'image_path'=>null, 'audio_path'=>null];
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
    $image_path = $a['image_path'];
    $audio_path = $a['audio_path'];

    if (!$title || !$content) {
        $error = "Заполните заголовок и текст!";
    } else {
        // Загрузка изображения
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $newName = 'img_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $dest = __DIR__ . '/uploads/articles/' . $newName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    if ($image_path && file_exists(__DIR__ . '/' . $image_path)) @unlink(__DIR__ . '/' . $image_path);
                    $image_path = 'uploads/articles/' . $newName;
                }
            }
        }
        // Загрузка аудио
        if (!empty($_FILES['audio']['name']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['audio']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['mp3','wav','ogg','m4a']) && $_FILES['audio']['size'] < 10*1024*1024) {
                $newName = 'aud_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $dest = __DIR__ . '/uploads/articles/' . $newName;
                if (move_uploaded_file($_FILES['audio']['tmp_name'], $dest)) {
                    if ($audio_path && file_exists(__DIR__ . '/' . $audio_path)) @unlink(__DIR__ . '/' . $audio_path);
                    $audio_path = 'uploads/articles/' . $newName;
                }
            }
        }

        if ($id) {
            $stmt = $pdo->prepare("UPDATE articles SET title=?, content=?, category_id=?, image_path=?, audio_path=?, created_at=CURRENT_DATE WHERE id=? AND author=?");
            $stmt->execute([$title, $content, $category_id, $image_path, $audio_path, $id, $user['login']]);
            $success = "Статья обновлена!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO articles (title, content, author, category_id, image_path, audio_path) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $content, $user['login'], $category_id, $image_path, $audio_path]);
            $success = "Статья опубликована!";
        }
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $id ? 'Редактирование' : 'Новая статья' ?> — infowik</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav>
        <button class="theme-toggle" onclick="toggleTheme()">🌓</button>
        <a href="index.php">← Отмена</a>
    </nav>
</header>
<main>
    <h2><?= $id ? '✏️ Редактирование' : '➕ Новая статья' ?></h2>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="flash"><?= e($success) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Заголовок:</label>
        <input type="text" name="title" value="<?= e($a['title']) ?>" required>
        <label>Категория:</label>
        <select name="category_id">
            <option value="">-- Без категории --</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $a['category_id']==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label>Текст статьи:</label>
        <textarea name="content" required><?= e($a['content']) ?></textarea>
        <label>🖼 Изображение (jpg/png/gif, необязательно):</label>
        <input type="file" name="image" accept="image/*">
        <?php if ($a['image_path']): ?><p><small>Текущее: <a href="<?= e($a['image_path']) ?>" target="_blank">посмотреть</a></small></p><?php endif; ?>
        <label>🎵 Аудио (mp3/wav, до 10 МБ, необязательно):</label>
        <input type="file" name="audio" accept="audio/*">
        <?php if ($a['audio_path']): ?><p><small>Текущее: <a href="<?= e($a['audio_path']) ?>" target="_blank">послушать</a></small></p><?php endif; ?>
        <button type="submit">Сохранить</button>
    </form>
</main>
<script src="script.js"></script>
</body>
</html>