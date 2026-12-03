<?php
require 'config.php';
$target_login = trim($_GET['user'] ?? '');
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM users WHERE login=?");
$stmt->execute([$target_login]);
$target = $stmt->fetch();

if (!$target) { header("Location: index.php"); exit; }

$articles = $pdo->prepare("SELECT * FROM articles WHERE author=? ORDER BY id DESC");
$articles->execute([$target_login]);
$articles = $articles->fetchAll();

$likesCount = $pdo->prepare("SELECT COUNT(*) FROM profile_likes WHERE user_id=?");
$likesCount->execute([$target['id']]);
$likesCount = $likesCount->fetchColumn();

$myLiked = false;
if ($user && $user['id'] != $target['id']) {
    $chk = $pdo->prepare("SELECT 1 FROM profile_likes WHERE user_id=? AND liker_id=?");
    $chk->execute([$target['id'], $user['id']]);
    $myLiked = (bool)$chk->fetch();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Профиль <?= e($target['login']) ?> — infowik</title>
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
        <?php endif; ?>
    </nav>
</header>
<main>
    <div class="profile-header">
        <img src="<?= $target['avatar'] ? e($target['avatar']) : 'https://via.placeholder.com/100/2563eb/ffffff?text='.urlencode(mb_substr($target['login'],0,1)) ?>" class="avatar" alt="avatar">
        <div>
            <h2 style="border:none;margin:0"><?= e($target['login']) ?> <?= $target['is_admin'] ? '👑' : '' ?></h2>
            <p class="meta">📅 Регистрация: <?= date('d.m.Y', strtotime($target['created_at'])) ?></p>
            <p class="meta">⭐ Лайков профиля: <strong><?= $likesCount ?></strong></p>
            <p class="meta">📝 Статей: <strong><?= count($articles) ?></strong></p>
            <?php if ($target['bio']): ?><p><?= nl2br(e($target['bio'])) ?></p><?php endif; ?>
            <?php if ($user && $user['id'] != $target['id']): ?>
                <form method="POST" action="profile_like.php" style="display:inline">
                    <input type="hidden" name="user_id" value="<?= $target['id'] ?>">
                    <button type="submit"><?= $myLiked ? '💔 Отменить лайк' : '⭐ Лайк профилю' ?></button>
                </form>
            <?php endif; ?>
            <?php if ($user && $user['login'] === $target['login']): ?>
                <a href="settings.php" class="btn">⚙️ Настройки профиля</a>
            <?php endif; ?>
        </div>
    </div>

    <h3>📚 Статьи пользователя</h3>
    <ul class="list">
        <?php foreach ($articles as $a): ?>
            <li>
                <a href="article.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a>
                <small>❤️ <?= $a['likes'] ?> · 👁 <?= $a['views'] ?> · <?= e($a['created_at']) ?></small>
            </li>
        <?php endforeach; ?>
        <?php if (empty($articles)): ?><li>Пока нет статей.</li><?php endif; ?>
    </ul>
</main>
<footer>© 2026 infowik</footer>
<script src="script.js"></script>
</body>
</html>