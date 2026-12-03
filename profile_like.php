<?php
require 'config.php';
$user = currentUser();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php"); exit; }

$target_id = (int)($_POST['user_id'] ?? 0);
if ($target_id == $user['id']) { header("Location: index.php"); exit; }

$stmt = $pdo->prepare("SELECT 1 FROM profile_likes WHERE user_id=? AND liker_id=?");
$stmt->execute([$target_id, $user['id']]);

if ($stmt->fetch()) {
    $pdo->prepare("DELETE FROM profile_likes WHERE user_id=? AND liker_id=?")->execute([$target_id, $user['id']]);
} else {
    $pdo->prepare("INSERT INTO profile_likes (user_id, liker_id) VALUES (?, ?)")->execute([$target_id, $user['id']]);
}
header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;