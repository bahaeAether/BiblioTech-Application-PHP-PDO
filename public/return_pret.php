<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: prets.php');
    exit;
}

require_once __DIR__ . '/../config/auth.php';

requireLogin();

$pdo = require_once __DIR__ . '/../config/database.php';

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    header('Location: prets.php?error=1');
    exit;
}

try {

    $pdo->beginTransaction();

    // Check whether the loan exists
    $sql = "SELECT id, ouvrage_id, date_retour_reelle
            FROM pret
            WHERE id = :id
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);

    $pret = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pret) {
        $pdo->rollBack();
        header('Location: prets.php?error=1');
        exit;
    }

    // Check whether the book has already been returned
    if ($pret['date_retour_reelle'] !== null) {
        $pdo->rollBack();
        header('Location: prets.php?error=2');
        exit;
    }

    // Update the actual return date
    $sql = "UPDATE pret
            SET date_retour_reelle = CURRENT_DATE
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);

    // Restore one available copy
    $sql = "UPDATE ouvrage
            SET nombre_exemplaires = nombre_exemplaires + 1
            WHERE id = :ouvrage_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['ouvrage_id' => $pret['ouvrage_id']]);

    $pdo->commit();

    header('Location: prets.php?success=2');
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header('Location: prets.php?error=3');
    exit;
}
