<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

$pdo = require_once __DIR__ . '/../config/database.php';

$error = '';

// Retrieve active members
$sql = "SELECT id, nom, prenom
        FROM adherent
        WHERE statut = 'actif'
        ORDER BY nom, prenom";

$stmt = $pdo->query($sql);
$adherents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retrieve books with available copies
$sql = "SELECT id, titre, auteur, nombre_exemplaires
        FROM ouvrage
        WHERE nombre_exemplaires > 0
        ORDER BY titre";

$stmt = $pdo->query($sql);
$ouvrages = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $adherentId = filter_var(
        $_POST['adherent_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $ouvrageId = filter_var(
        $_POST['ouvrage_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($adherentId === false || $adherentId <= 0) {
        $error = 'Veuillez sélectionner un adhérent valide.';
    } elseif ($ouvrageId === false || $ouvrageId <= 0) {
        $error = 'Veuillez sélectionner un ouvrage valide.';
    }

    if ($error === '') {

        try {
            $pdo->beginTransaction();

            // Verify that the member exists and is active
            $sql = "SELECT id
                    FROM adherent
                    WHERE id = :id
                    AND statut = 'actif'";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $adherentId]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Adhérent invalide ou suspendu.');
            }

            // Lock the book row to prevent simultaneous stock updates
            $sql = "SELECT nombre_exemplaires
                    FROM ouvrage
                    WHERE id = :id
                    FOR UPDATE";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $ouvrageId]);

            $ouvrage = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ouvrage || $ouvrage['nombre_exemplaires'] <= 0) {
                throw new RuntimeException('Aucun exemplaire disponible.');
            }

            // Create the loan
            $sql = "INSERT INTO pret (
                        adherent_id,
                        ouvrage_id,
                        date_sortie,
                        date_retour_prevue
                    )
                    VALUES (
                        :adherent_id,
                        :ouvrage_id,
                        CURRENT_DATE,
                        CURRENT_DATE + INTERVAL '14 days'
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'adherent_id' => $adherentId,
                'ouvrage_id' => $ouvrageId
            ]);

            // Decrease available stock
            $sql = "UPDATE ouvrage
                    SET nombre_exemplaires = nombre_exemplaires - 1
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $ouvrageId]);

            $pdo->commit();

            header('Location: prets.php?success=1');
            exit;

        } catch (PDOException | RuntimeException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof RuntimeException) {
                $error = $e->getMessage();
            } else {
                $error = 'Une erreur est survenue lors de la création du prêt.';
            }
        }
    }
}

?>

<?php
$pageTitle = 'Créer un prêt';
require_once __DIR__ . '/view/header.php';
?>

<h1>Créer un prêt</h1>

<p>
    <a href="prets.php" class="btn btn-secondary">Retour aux prêts</a>
</p>

<?php if ($error !== ''): ?>
    <p class="message-error">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST" action="create_pret.php">

    <div>
        <label for="adherent_id">Adhérent :</label>

        <select name="adherent_id" id="adherent_id" required>
            <option value="">-- Sélectionner un adhérent --</option>

            <?php foreach ($adherents as $adherent): ?>
                <option value="<?= htmlspecialchars($adherent['id']) ?>">
                    <?= htmlspecialchars($adherent['prenom'] . ' ' . $adherent['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label for="ouvrage_id">Ouvrage :</label>

        <select name="ouvrage_id" id="ouvrage_id" required>
            <option value="">-- Sélectionner un ouvrage --</option>

            <?php foreach ($ouvrages as $ouvrage): ?>
                <option value="<?= htmlspecialchars($ouvrage['id']) ?>">
                    <?= htmlspecialchars(
                        $ouvrage['titre'] . ' - ' .
                        $ouvrage['auteur'] . ' (' .
                        $ouvrage['nombre_exemplaires'] . ' disponibles)'
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <p>Durée du prêt : 14 jours.</p>

    <button type="submit">Enregistrer le prêt</button>

</form>

<?php require_once __DIR__ . '/view/footer.php'; ?>

