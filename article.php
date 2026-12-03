<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->execute([$id]);
$a = $stmt->fetch();

if (!$a) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= e($a['title']) ?> — WikiSite</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php">Wiki<span>Site</span></a></h1>
        <nav>
            <a href="index.php">← На главную</a>
            <?php if (isset($_SESSION['user'])): ?>
                <a href="edit.php">➕ Новая статья</a>
                <a href="logout.php">Выйти</a>
            <?php else: ?>
                <a href="login.php">Вход</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <h2><?= e($a['title']) ?></h2>
        <div class="meta">Автор: <b><?= e($a['author']) ?></b> · <?= e($a['created_at']) ?></div>
        <div class="text"><?= nl2br(e($a['content'])) ?></div>
        
        <?php if (isset($_SESSION['user']) && $_SESSION['user'] === $a['author']): ?>
            <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
            <a href="edit.php?id=<?= $a['id'] ?>" class="btn">✏️ Редактировать</a>
            <a href="delete.php?id=<?= $a['id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить эту статью?')">🗑 Удалить</a>
        <?php endif; ?>
    </main>
    <footer>© 2026 WikiSite</footer>
</body>
</html>