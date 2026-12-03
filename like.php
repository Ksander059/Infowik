<?php
require 'config.php';
$user = currentUser();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php"); exit; }

$article_id = (int)($_POST['article_id'] ?? 0);
$stmt = $pdo->prepare("SELECT 1 FROM likes WHERE article_id=? AND user_id=?");
$stmt->execute([$article_id, $user['id']]);

if ($stmt->fetch()) {
    $pdo->prepare("DELETE FROM likes WHERE article_id=? AND user_id=?")->execute([$article_id, $user['id']]);
    $pdo->prepare("UPDATE articles SET likes=GREATEST(likes-1,0) WHERE id=?")->execute([$article_id]);
} else {
    $pdo->prepare("INSERT INTO likes (article_id, user_id) VALUES (?, ?)")->execute([$article_id, $user['id']]);
    $pdo->prepare("UPDATE articles SET likes=likes+1 WHERE id=?")->execute([$article_id]);
}
header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;