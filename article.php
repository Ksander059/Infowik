<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$user = currentUser();

$stmt = $pdo->prepare("SELECT a.*, c.name as cat_name FROM articles a LEFT JOIN categories c ON a.category_id=c.id WHERE a.id=?");
$stmt->execute([$id]);
$a = $stmt->fetch();

if (!$a) { header("Location: index.php"); exit; }

// Увеличиваем счётчик просмотров
$pdo->prepare("UPDATE articles SET views=views+1 WHERE id=?")->execute([$id]);

// Комментарии
$comments = $pdo->prepare("SELECT cm.*, u.login, u.avatar FROM comments cm JOIN users u ON cm.user_id=u.id WHERE cm.article_id=? ORDER BY cm.created_at DESC");
$comments->execute([$id]);
$comments = $comments->fetchAll();

// Лайкнул ли текущий пользователь
$liked = false;
if ($user) {
    $chk = $pdo->prepare("SELECT 1 FROM likes WHERE article_id=? AND user_id=?");
    $chk->execute([$id, $user['id']]);
    $liked = (bool)$chk->fetch();
}

// Лайки профиля автора
$authorStmt = $pdo->prepare("SELECT * FROM users WHERE login=?");
$authorStmt->execute([$a['author']]);
$author = $authorStmt->fetch();
$authorLikes = $pdo->prepare("SELECT COUNT(*) FROM profile_likes WHERE user_id=?");
$authorLikes->execute([$author['id']]);
$authorLikesCount = $authorLikes->fetchColumn();

$authorLiked = false;
if ($user && $user['id'] != $author['id']) {
    $chk = $pdo->prepare("SELECT 1 FROM profile_likes WHERE user_id=? AND liker_id=?");
    $chk->execute([$author['id'], $user['id']]);
    $authorLiked = (bool)$chk->fetch();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= e($a['title']) ?> — infowik</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav>
        <button class="theme-toggle" onclick="toggleTheme()">🌓</button>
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
    <h2><?= e($a['title']) ?></h2>
    <div class="meta">
        👤 <a href="profile.php?user=<?= e($a['author']) ?>" style="color:var(--primary);text-decoration:none"><strong><?= e($a['author']) ?></strong></a>
        · 📁 <?= e($a['cat_name'] ?? 'Без категории') ?>
        · 👁 <?= $a['views'] ?> просмотров
        · ❤️ <?= $a['likes'] ?> лайков
        · 📅 <?= e($a['created_at']) ?>
    </div>

    <?php if ($a['image_path']): ?>
        <img src="<?= e($a['image_path']) ?>" class="article-image" alt="<?= e($a['title']) ?>">
    <?php endif; ?>

    <div class="text"><?= nl2br(e($a['content'])) ?></div>

    <?php if ($a['audio_path']): ?>
        <h3>🎵 Аудио</h3>
        <audio controls class="article-audio"><source src="<?= e($a['audio_path']) ?>"></audio>
    <?php endif; ?>

    <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
        <?php if ($user): ?>
            <form method="POST" action="like.php" style="display:inline">
                <input type="hidden" name="article_id" value="<?= $a['id'] ?>">
                <button type="submit"><?= $liked ? '💔 Убрать лайк' : '❤️ Лайк' ?></button>
            </form>
        <?php endif; ?>
        <?php if ($user && $user['login'] === $a['author']): ?>
            <a href="edit.php?id=<?= $a['id'] ?>" class="btn">✏️ Редактировать</a>
            <a href="delete.php?id=<?= $a['id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить?')">🗑 Удалить</a>
        <?php endif; ?>
        <?php if ($user && $user['id'] != $author['id']): ?>
            <form method="POST" action="profile_like.php" style="display:inline">
                <input type="hidden" name="user_id" value="<?= $author['id'] ?>">
                <button type="submit" class="btn btn-secondary"><?= $authorLiked ? '💔 Отменить лайк профиля' : '⭐ Лайк профилю автора' ?></button>
            </form>
        <?php endif; ?>
    </div>

    <hr style="margin:25px 0;border:0;border-top:1px solid var(--border)">

    <h3>💬 Комментарии (<?= count($comments) ?>)</h3>
    <?php if ($user): ?>
        <form method="POST" action="comment.php" style="margin-bottom:20px">
            <input type="hidden" name="article_id" value="<?= $a['id'] ?>">
            <textarea name="content" placeholder="Напишите комментарий..." required></textarea>
            <button type="submit">Отправить</button>
        </form>
    <?php else: ?>
        <p class="flash info"><a href="login.php">Войдите</a>, чтобы комментировать</p>
    <?php endif; ?>

    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <strong><a href="profile.php?user=<?= e($c['login']) ?>" style="color:var(--primary);text-decoration:none"><?= e($c['login']) ?></a></strong>
            <small>· <?= date('d.m.Y H:i', strtotime($c['created_at'])) ?></small>
            <p style="margin-top:6px"><?= nl2br(e($c['content'])) ?></p>
        </div>
    <?php endforeach; ?>
</main>
<footer>© 2026 infowik</footer>
<script src="script.js"></script>
</body>
</html>