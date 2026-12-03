<?php
require 'config.php';
$user = currentUser();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php"); exit; }

$article_id = (int)($_POST['article_id'] ?? 0);
$content = trim($_POST['content'] ?? '');

if ($content) {
    $stmt = $pdo->prepare("INSERT INTO comments (article_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$article_id, $user['id'], $content]);
}
header("Location: article.php?id=$article_id");
exit;