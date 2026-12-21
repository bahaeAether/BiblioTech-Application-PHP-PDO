<?php

$pdo = require_once __DIR__ . '/../config/database.php';

$query = $pdo->query('SELECT * FROM ouvrage');

$ouvrages = $query->fetchAll(PDO::FETCH_ASSOC);

?>

<h1>Catalogue de la Médiathèque</h1>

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
