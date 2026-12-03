<?php
require 'config.php';

$q = trim($_GET['q'] ?? '');
if ($q) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE title LIKE ? OR content LIKE ? ORDER BY id DESC");
    $searchTerm = "%$q%";
    $stmt->execute([$searchTerm, $searchTerm]);
} else {
    $stmt = $pdo->query("SELECT * FROM articles ORDER BY id DESC");
}
$articles = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>WikiSite</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1><a href="index.php">Wiki<span>Site</span></a></h1>
        <nav>
            <form action="index.php" method="GET" style="display:inline">
                <input type="text" name="q" placeholder="Поиск..." value="<?= e($q) ?>">
                <button type="submit">🔍</button>
            </form>
            <?php if (isset($_SESSION['user'])): ?>
                <a href="edit.php">➕ Новая статья</a>
                <a href="logout.php">Выйти (<?= e($_SESSION['user']) ?>)</a>
            <?php else: ?>
                <a href="login.php">Вход</a>
                <a href="register.php">Регистрация</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <h2>📚 Все статьи (<?= count($articles) ?>)</h2>
        <?php if ($q): ?><p>Результаты поиска: "<strong><?= e($q) ?></strong>"</p><?php endif; ?>
        <ul class="list">
            <?php foreach ($articles as $a): ?>
                <li>
                    <a href="article.php?id=<?= $a['id'] ?>"><b><?= e($a['title']) ?></b></a>
                    <small>Автор: <?= e($a['author']) ?> · <?= e($a['created_at']) ?></small>
                </li>
            <?php endforeach; ?>
            <?php if (empty($articles)): ?>
                <li>Статей не найдено.</li>
            <?php endif; ?>
        </ul>
    </main>
    <footer>© 2026 WikiSite — учебный проект</footer>
</body>
</html>