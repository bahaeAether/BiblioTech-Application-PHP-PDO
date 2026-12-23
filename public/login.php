<?php

session_start();

if (isset($_SESSION['id']) && isset($_SESSION['nom'])) {
    header('Location: index.php');
    exit;
}

$pdo = require_once __DIR__ . '/../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    $sql = "SELECT * FROM utilisateur WHERE nom = :nom";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'nom' => $nom
    ]);

    $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
        $_SESSION['id'] = $utilisateur['id'];
        $_SESSION['nom'] = $utilisateur['nom'];

        session_regenerate_id(true);
        header('Location: index.php');

        exit;
    } else {
        $error = 'Nom d’utilisateur ou mot de passe incorrect.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Connexion - Médiathèque</title>
</head>

<body>

    <h1>Connexion</h1>

    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <div>
            <label for="nom">Nom d'utilisateur :</label>
            <input type="text" id="nom" name="nom" required>
        </div>

        <div>
            <label for="mot_de_passe">Mot de passe :</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>
        </div>

        <button type="submit">Se connecter</button>
    </form>

    <!-- <?php print_r($utilisateur); ?> -->

</body>

</html>
