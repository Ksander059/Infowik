<?php
require 'config.php';

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$user = currentUser();

if ($q) {
    $stmt = $pdo->prepare("SELECT a.*, c.name as cat_name FROM articles a LEFT JOIN categories c ON a.category_id=c.id WHERE a.title LIKE ? OR a.content LIKE ? ORDER BY a.id DESC");
    $s = "%$q%";
    $stmt->execute([$s, $s]);
} elseif ($cat) {
    $stmt = $pdo->prepare("SELECT a.*, c.name as cat_name FROM articles a LEFT JOIN categories c ON a.category_id=c.id WHERE a.category_id=? ORDER BY a.id DESC");
    $stmt->execute([$cat]);
} else {
    $stmt = $pdo->query("SELECT a.*, c.name as cat_name FROM articles a LEFT JOIN categories c ON a.category_id=c.id ORDER BY a.id DESC");
}
$articles = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$totalArticles = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>infowik — свободная энциклопедия</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav>
        <form action="index.php" method="GET" style="display:inline">
            <input type="text" name="q" placeholder="Поиск..." value="<?= e($q) ?>">
            <button type="submit">🔍</button>
        </form>
        <button class="theme-toggle" onclick="toggleTheme()" title="Сменить тему">🌓</button>
        <?php if ($user): ?>
            <a href="edit.php">➕ Статья</a>
            <a href="profile.php?user=<?= e($user['login']) ?>">👤 Профиль</a>
            <?php if ($user['is_admin']): ?><a href="admin.php">⚙️ Админка</a><?php endif; ?>
            <a href="logout.php">Выйти</a>
        <?php else: ?>
            <a href="login.php">Вход</a>
            <a href="register.php">Регистрация</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <h2>📚 infowik — свободная энциклопедия</h2>
    
    <div class="stats">
        <div class="stat-box"><div class="num"><?= $totalArticles ?></div><div class="lbl">Статей</div></div>
        <div class="stat-box"><div class="num"><?= $totalUsers ?></div><div class="lbl">Пользователей</div></div>
        <div class="stat-box"><div class="num"><?= count($categories) ?></div><div class="lbl">Категорий</div></div>
    </div>

    <h3>Категории</h3>
    <div class="categories">
        <a href="index.php" class="<?= !$cat ? 'active' : '' ?>">Все</a>
        <?php foreach ($categories as $c): ?>
            <a href="index.php?cat=<?= $c['id'] ?>" class="<?= $cat==$c['id']?'active':'' ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($q): ?><p class="flash info">Результаты поиска: "<strong><?= e($q) ?></strong>" — найдено <?= count($articles) ?></p><?php endif; ?>
    <?php if ($cat): $cn = $pdo->prepare("SELECT name FROM categories WHERE id=?"); $cn->execute([$cat]); $cn = $cn->fetch(); ?><p class="flash info">Категория: <strong><?= e($cn['name']) ?></strong></p><?php endif; ?>

    <ul class="list">
        <?php foreach ($articles as $a): ?>
            <li>
                <a href="article.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a>
                <small>👤 <?= e($a['author']) ?> · 📁 <?= e($a['cat_name'] ?? 'Без категории') ?> · ❤️ <?= $a['likes'] ?> · 👁 <?= $a['views'] ?> · <?= e($a['created_at']) ?></small>
            </li>
        <?php endforeach; ?>
        <?php if (empty($articles)): ?><li>Статей не найдено.</li><?php endif; ?>
    </ul>
</main>
<footer>© 2026 infowik — учебный проект</footer>
<script src="script.js"></script>
</body>
</html>