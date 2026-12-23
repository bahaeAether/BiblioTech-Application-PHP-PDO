<?php

// a file for creating an account.
// not accessible from any other page.

$pdo = require_once __DIR__ . '/../config/database.php';

$nom = 'bahae';
$email = 'bahae@biblio.com';
$motDePasse = '123456';

$hash = password_hash($motDePasse, PASSWORD_DEFAULT);

$sql = "INSERT INTO utilisateur (nom, email, mot_de_passe)
        VALUES (:nom, :email, :mot_de_passe)";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'nom' => $nom,
    'email' => $email,
    'mot_de_passe' => $hash
]);

echo "Compte administrateur créé avec succès.";

header('Location: login.php');
