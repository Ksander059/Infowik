<?php
require 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$error = '';

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ? AND author = ?");
    $stmt->execute([$id, $_SESSION['user']]);
    $a = $stmt->fetch();
    if (!$a) {
        header("Location: index.php");
        exit;
    }
} else {
    $a = ['title' => '', 'content' => ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    if (!$title || !$content) {
        $error = "Заполните все поля!";
    } else {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE articles SET title = ?, content = ?, created_at = CURRENT_DATE WHERE id = ?");
            $stmt->execute([$title, $content, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO articles (title, content, author) VALUES (?, ?, ?)");
            $stmt->execute([$title, $content, $_SESSION['user']]);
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
    <title><?= $id ? 'Редактирование' : 'Новая статья' ?> — WikiSite</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php">Wiki<span>Site</span></a></h1>
        <nav><a href="index.php">← Отмена</a></nav>
    </header>
    <main>
        <h2><?= $id ? '✏️ Редактирование' : '➕ Новая статья' ?></h2>
        <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <label>Заголовок:</label>
            <input type="text" name="title" value="<?= e($a['title']) ?>" required>
            <label>Текст статьи:</label>
            <textarea name="content" required><?= e($a['content']) ?></textarea>
            <button type="submit">Сохранить</button>
        </form>
    </main>
</body>
</html>