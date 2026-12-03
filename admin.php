<?php
require 'config.php';
$user = currentUser();
if (!$user || !$user['is_admin']) { header("Location: index.php"); exit; }

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete_article') {
        $id = (int)$_POST['article_id'];
        $a = $pdo->prepare("SELECT * FROM articles WHERE id=?");
        $a->execute([$id]); $a = $a->fetch();
        if ($a) {
            if ($a['image_path'] && file_exists(__DIR__.'/'.$a['image_path'])) @unlink(__DIR__.'/'.$a['image_path']);
            if ($a['audio_path'] && file_exists(__DIR__.'/'.$a['audio_path'])) @unlink(__DIR__.'/'.$a['audio_path']);
            $pdo->prepare("DELETE FROM articles WHERE id=?")->execute([$id]);
        }
    } elseif ($action === 'ban_user') {
        $id = (int)$_POST['user_id'];
        if ($id != $user['id']) {
            $pdo->prepare("UPDATE users SET is_banned=1 WHERE id=?")->execute([$id]);
        }
    } elseif ($action === 'unban_user') {
        $id = (int)$_POST['user_id'];
        $pdo->prepare("UPDATE users SET is_banned=0 WHERE id=?")->execute([$id]);
    }
}

$articles = $pdo->query("SELECT a.*, u.login as author_login FROM articles a JOIN users u ON a.author=u.login ORDER BY a.id DESC")->fetchAll();
$users = $pdo->query("SELECT * FROM users ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель — infowik</title>
    <link rel="stylesheet" href="style.css">
</head>
<body data-theme="<?= $_COOKIE['theme'] ?? 'light' ?>">
<header>
    <h1><a href="index.php">info<span>wik</span></a></h1>
    <nav>
        <button class="theme-toggle" onclick="toggleTheme()">🌓</button>
        <a href="index.php">← На сайт</a>
    </nav>
</header>
<main>
    <h2>⚙️ Админ-панель</h2>
    <p class="flash info">Вы вошли как администратор: <strong><?= e($user['login']) ?></strong></p>

    <h3>👥 Пользователи (<?= count($users) ?>)</h3>
    <table class="admin-table">
        <tr><th>ID</th><th>Логин</th><th>Админ</th><th>Забанен</th><th>Регистрация</th><th>Действия</th></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><a href="profile.php?user=<?= e($u['login']) ?>"><?= e($u['login']) ?></a></td>
            <td><?= $u['is_admin'] ? '👑 Да' : 'Нет' ?></td>
            <td><?= $u['is_banned'] ? '🚫 Да' : 'Нет' ?></td>
            <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
            <td>
                <?php if ($u['id'] != $user['id']): ?>
                    <?php if ($u['is_banned']): ?>
                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="unban_user"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><button type="submit" class="btn btn-secondary">Разбанить</button></form>
                    <?php else: ?>
                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="ban_user"><input type="hidden" name="user_id" value="<?= $u['id'] ?>"><button type="submit" class="btn btn-danger">Забанить</button></form>
                    <?php endif; ?>
                <?php else: ?>
                    <em>вы</em>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3 style="margin-top:30px">📚 Все статьи (<?= count($articles) ?>)</h3>
    <table class="admin-table">
        <tr><th>ID</th><th>Название</th><th>Автор</th><th>Лайки</th><th>Просмотры</th><th>Действия</th></tr>
        <?php foreach ($articles as $a): ?>
        <tr>
            <td><?= $a['id'] ?></td>
            <td><a href="article.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a></td>
            <td><?= e($a['author_login']) ?></td>
            <td>❤️ <?= $a['likes'] ?></td>
            <td>👁 <?= $a['views'] ?></td>
            <td>
                <form method="POST" style="display:inline"><input type="hidden" name="action" value="delete_article"><input type="hidden" name="article_id" value="<?= $a['id'] ?>"><button type="submit" class="btn btn-danger" onclick="return confirm('Удалить статью?')">🗑 Удалить</button></form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</main>
<footer>© 2026 infowik</footer>
<script src="script.js"></script>
</body>
</html>