<?php
require 'config.php';
$user = currentUser();
if (!$user) { header("Location: login.php"); exit; }

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id=?");
$stmt->execute([$id]);
$a = $stmt->fetch();

if ($a && ($a['author'] === $user['login'] || $user['is_admin'])) {
    if ($a['image_path'] && file_exists(__DIR__.'/'.$a['image_path'])) @unlink(__DIR__.'/'.$a['image_path']);
    if ($a['audio_path'] && file_exists(__DIR__.'/'.$a['audio_path'])) @unlink(__DIR__.'/'.$a['audio_path']);
    $pdo->prepare("DELETE FROM articles WHERE id=?")->execute([$id]);
}
header("Location: index.php");
exit;