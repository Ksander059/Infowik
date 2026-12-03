<?php
require 'config.php';
if (!isset($_SESSION['user'])) { header("Location: login.php"); exit; }

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("DELETE FROM articles WHERE id = ? AND author = ?");
$stmt->execute([$id, $_SESSION['user']]);

header("Location: index.php");
exit;