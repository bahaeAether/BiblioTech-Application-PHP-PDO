<?php

$pdo = require_once __DIR__ . '/../config/database.php';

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
