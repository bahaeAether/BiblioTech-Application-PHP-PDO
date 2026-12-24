<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../config/auth.php';

requireLogin();

$pdo = require_once __DIR__ . '/../config/database.php';

$id = $_POST['id'] ?? '';
$id = filter_var($id, FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: index.php?error=2');
    exit;
}

$sql = "SELECT * FROM ouvrage WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    'id' => $id
]);
$ouvrage = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ouvrage) {
    header("Location: index.php?error=1");
    exit;
}

try {
    $sql = "DELETE FROM ouvrage WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);

    header('Location: index.php?success=3');
    exit;

} catch (PDOException $e) {
    header('Location: index.php?error=2');
    exit;
}

