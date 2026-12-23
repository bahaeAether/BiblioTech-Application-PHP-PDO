<?php

session_start();

if (!isset($_SESSION['id']) || !isset($_SESSION['nom'])) {
    header('Location: login.php');
    exit;
}

$pdo = require_once __DIR__ . '/../config/database.php';

// create ouvrage block (unfinished)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo '<pre>';
    print_r($_POST);
    echo '</pre>';
    exit;
}

$titre = '';

if (isset($_GET['titre']) && is_string($_GET['titre'])) {
    $titre = trim($_GET['titre']);
}

$sql = "SELECT * FROM ouvrage WHERE titre ILIKE :titre";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'titre' => '%' . $titre . '%'
]);

$ouvrages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<h1>Catalogue de la Médiathèque</h1>

<p>
    Bonjour <?= htmlspecialchars($_SESSION['nom']) ?> !
</p>

<h2>Ajouter un ouvrage</h2>

<form method="POST" action="">
    <div>
        <label for="titre">Titre :</label>
        <input type="text" id="titre" name="titre" required>
    </div>

    <div>
        <label for="auteur">Auteur :</label>
        <input type="text" id="auteur" name="auteur" required>
    </div>

    <div>
        <label for="isbn">ISBN :</label>
        <input type="text" id="isbn" name="isbn" required>
    </div>

    <div>
        <label for="annee_publication">Année de publication :</label>
        <input type="number" id="annee_publication" name="annee_publication">
    </div>

    <div>
        <label for="nombre_exemplaires">Nombre d'exemplaires :</label>
        <input type="number" id="nombre_exemplaires" name="nombre_exemplaires" value="1" min="0" required>
    </div>

    <button type="submit">Ajouter</button>
</form>

<?php if ($titre !== ''): ?>
    <p>
        Résultats pour :
        <?= htmlspecialchars($titre) ?>
    </p>
<?php endif; ?>

<table border="1" cellpadding="8">
    <thead>
        <tr>
            <th>ID</th>
            <th>Titre</th>
            <th>ISBN</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($ouvrages as $ouvrage): ?>
            <tr>
                <td><?= htmlspecialchars($ouvrage['id']) ?></td>
                <td><?= htmlspecialchars($ouvrage['titre']) ?></td>
                <td><?= htmlspecialchars($ouvrage['isbn']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<form method="GET" action="">
    <input type="text" name="titre" placeholder="Rechercher un ouvrage...">

    <button type="submit">Rechercher</button>
</form>

<div>
    <a href="logout.php">Se déconnecter</a>
</div>
