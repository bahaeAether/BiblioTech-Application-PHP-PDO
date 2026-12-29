<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

$pdo = require_once __DIR__ . '/../config/database.php';

$sql = "SELECT
            pret.id,
            adherent.nom,
            adherent.prenom,
            ouvrage.titre,
            pret.date_sortie,
            pret.date_retour_prevue,
            pret.date_retour_reelle,
            CASE
                WHEN pret.date_retour_reelle IS NOT NULL THEN 'Rendu'
                WHEN pret.date_retour_prevue < CURRENT_DATE THEN 'En retard'
                ELSE 'En cours'
            END AS statut
        FROM pret
        INNER JOIN adherent
            ON pret.adherent_id = adherent.id
        INNER JOIN ouvrage
            ON pret.ouvrage_id = ouvrage.id
        ORDER BY pret.id DESC";

$stmt = $pdo->query($sql);
$prets = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<h1>Gestion des prêts</h1>

<p>
    Bonjour <?= htmlspecialchars($_SESSION['nom']) ?> !
</p>

<p>
    <a href="index.php">Retour au catalogue</a> |
    <a href="logout.php">Se déconnecter</a>
</p>

<p>
    <a href="create_pret.php">+ Nouveau prêt</a>
</p>

<?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
    <p style="color: green;">
        Le prêt a été enregistré avec succès.
    </p>
<?php endif; ?>

<?php if (isset($_GET['success']) && $_GET['success'] === '2'): ?>
    <p style="color: green;">
        Le retour du livre a été enregistré avec succès.
    </p>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] === '1'): ?>
    <p style="color: red;">
        Prêt introuvable ou identifiant invalide.
    </p>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] === '2'): ?>
    <p style="color: red;">
        Ce livre a déjà été rendu.
    </p>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] === '3'): ?>
    <p style="color: red;">
        Une erreur est survenue lors du retour du livre.
    </p>
<?php endif; ?>

<h2>Liste des prêts</h2>

<table border="1" cellpadding="8">

    <thead>
        <tr>
            <th>ID</th>
            <th>Adhérent</th>
            <th>Ouvrage</th>
            <th>Date de sortie</th>
            <th>Retour prévu</th>
            <th>Retour réel</th>
            <th>Statut</th>
            <th>Action</th>
        </tr>
    </thead>

    <tbody>

        <?php if (empty($prets)): ?>

            <tr>
                <td colspan="8">Aucun prêt enregistré.</td>
            </tr>

        <?php else: ?>

            <?php foreach ($prets as $pret): ?>

                <tr>
                    <td><?= htmlspecialchars($pret['id']) ?></td>

                    <td>
                        <?= htmlspecialchars(
                            $pret['prenom'] . ' ' . $pret['nom']
                        ) ?>
                    </td>

                    <td><?= htmlspecialchars($pret['titre']) ?></td>

                    <td><?= htmlspecialchars($pret['date_sortie']) ?></td>

                    <td><?= htmlspecialchars($pret['date_retour_prevue']) ?></td>

                    <td>
                        <?= htmlspecialchars(
                            $pret['date_retour_reelle'] ?? 'Non rendu'
                        ) ?>
                    </td>

                    <td><?= htmlspecialchars($pret['statut']) ?></td>

                    <td>

                        <?php if ($pret['date_retour_reelle'] === null): ?>

                            <form method="POST" action="return_pret.php"
                                onsubmit="return confirm('Confirmer le retour de ce livre ?');">

                                <input type="hidden" name="id" value="<?= htmlspecialchars($pret['id']) ?>">

                                <button type="submit">
                                    Enregistrer le retour
                                </button>

                            </form>

                        <?php else: ?>

                            Déjà rendu

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php endif; ?>

    </tbody>

</table>
