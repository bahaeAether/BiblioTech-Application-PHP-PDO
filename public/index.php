<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

$pdo = require_once __DIR__ . '/../config/database.php';

$sql = "SELECT * FROM categorie ORDER BY libelle";
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

$titre = '';
$auteur = '';
$isbn = '';
$anneePublication = '';
$nombreExemplaires = '1';
$selectedCategories = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');

    $selectedCategories = $_POST['categories'] ?? [];

    $anneePublication = $_POST['annee_publication'] ?? '';
    $nombreExemplaires = $_POST['nombre_exemplaires'] ?? '';

    if ($titre === '' || $auteur === '' || $isbn === '') {
        $error = 'Le titre, l’auteur et l’ISBN sont obligatoires.';
    }

    if (!is_array($selectedCategories)) {
        $error = 'Veuillez sélectionner une catégorie.';
        $selectedCategories = [];
    } elseif (empty($selectedCategories)) {
        $error = 'Les catégories sélectionnées sont invalides.';
    }

    $validCategoryIds = array_map('intval', array_column($categories, 'id'));

    if ($error === '') {

        foreach ($selectedCategories as $categorieId) {

            $categorieId = filter_var(
                $categorieId,
                FILTER_VALIDATE_INT
            );

            if (
                $categorieId === false ||
                $categorieId <= 0 ||
                !in_array($categorieId, $validCategoryIds, true)
            ) {
                $error = 'Une ou plusieurs catégories sont invalides.';
                break;
            }
        }
    }

    if ($anneePublication !== '') {

        $anneePublication = filter_var(
            $anneePublication,
            FILTER_VALIDATE_INT
        );

        if ($anneePublication === false || $anneePublication < 0) {
            $error = 'L’année de publication est invalide.';
        }

    } else {
        $anneePublication = null;
    }

    $nombreExemplaires = filter_var(
        $nombreExemplaires,
        FILTER_VALIDATE_INT
    );

    if ($nombreExemplaires === false || $nombreExemplaires < 0) {
        $error = 'Le nombre d’exemplaires doit être un entier positif ou nul.';
    }

    if ($error === '') {

        try {

            $pdo->beginTransaction();

            $sql = "INSERT INTO ouvrage (
                        titre,
                        auteur,
                        isbn,
                        annee_publication,
                        nombre_exemplaires
                    )
                    VALUES (
                        :titre,
                        :auteur,
                        :isbn,
                        :annee_publication,
                        :nombre_exemplaires
                    )
                    RETURNING id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'titre' => $titre,
                'auteur' => $auteur,
                'isbn' => $isbn,
                'annee_publication' => $anneePublication,
                'nombre_exemplaires' => $nombreExemplaires
            ]);

            $ouvrageId = $stmt->fetchColumn();

            $sql = "INSERT INTO ouvrage_categorie (
                        ouvrage_id,
                        categorie_id
                    )
                    VALUES (
                        :ouvrage_id,
                        :categorie_id
                    )";

            $stmt = $pdo->prepare($sql);

            foreach ($selectedCategories as $categorieId) {

                $stmt->execute([
                    'ouvrage_id' => $ouvrageId,
                    'categorie_id' => $categorieId
                ]);
            }

            $pdo->commit();

            header('Location: index.php?success=1');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23505') {
                $error = 'Cet ISBN existe déjà dans le catalogue.';
            } else {
                $error = 'Une erreur est survenue lors de l’ajout de l’ouvrage.';
            }
        }
    }
}


if (isset($_GET['success']) && $_GET['success'] === '1') {
    $success = 'L’ouvrage a été ajouté avec succès.';
}

if (isset($_GET['success']) && $_GET['success'] === '2') {
    $success = 'L’ouvrage a été modifié avec succès.';
}

if (isset($_GET['success']) && $_GET['success'] === '3') {
    $success = 'L’ouvrage a été supprimé avec succès.';
}


if (isset($_GET['error']) && $_GET['error'] === '1') {
    $error = 'Ouvrage introuvable.';
}

if (isset($_GET['error']) && $_GET['error'] === '2') {
    $error = "Une erreur est survenue lors de la suppression de l'ouvrage.";
}


$searchTitre = '';

if (isset($_GET['titre']) && is_string($_GET['titre'])) {
    $searchTitre = trim($_GET['titre']);
}

$sql = "SELECT
            ouvrage.id,
            ouvrage.titre,
            ouvrage.auteur,
            ouvrage.isbn,
            ouvrage.nombre_exemplaires,
            COALESCE(
                STRING_AGG(categorie.libelle, ', '),
                'Aucune catégorie'
            ) AS categories

        FROM ouvrage

        LEFT JOIN ouvrage_categorie
            ON ouvrage.id = ouvrage_categorie.ouvrage_id

        LEFT JOIN categorie
            ON ouvrage_categorie.categorie_id = categorie.id

        WHERE ouvrage.titre ILIKE :titre
        OR ouvrage.auteur ILIKE :titre

        GROUP BY
            ouvrage.id,
            ouvrage.titre,
            ouvrage.auteur,
            ouvrage.isbn,
            ouvrage.nombre_exemplaires

        ORDER BY ouvrage.id";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'titre' => '%' . $searchTitre . '%'
]);

$ouvrages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php
$pageTitle = 'Catalogue';
require_once __DIR__ . '/view/header.php';
?>

<h1>Catalogue de la Médiathèque</h1>

<p>
    Bonjour <?= htmlspecialchars($_SESSION['nom']) ?> !
</p>

<?php if ($success !== ''): ?>
    <p class="message-success">
        <?= htmlspecialchars($success) ?>
    </p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="message-error">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>


<section class="form-card">

    <details class="add-book-panel">

        <summary class="add-book-button">
            + Ajouter un ouvrage
        </summary>

        <form method="POST" action="index.php">

            <div class="form-group">
                <label for="titre">Titre :</label>

                <input type="text" id="titre" name="titre" value="<?= htmlspecialchars($titre) ?>" required>
            </div>

            <div class="form-group">
                <label for="auteur">Auteur :</label>

                <input type="text" id="auteur" name="auteur" value="<?= htmlspecialchars($auteur) ?>" required>
            </div>

            <div class="form-group">
                <label for="isbn">ISBN :</label>

                <input type="text" id="isbn" name="isbn" value="<?= htmlspecialchars($isbn) ?>" required>
            </div>


            <div class="form-group">
                <label>Catégories :</label>

                <div class="category-options">
                    <?php foreach ($categories as $categorie): ?>
                        <label class="checkbox-label">
                            <input type="checkbox" name="categories[]" value="<?= htmlspecialchars($categorie['id']) ?>">
                            <span><?= htmlspecialchars($categorie['libelle']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>


            <div class="form-group">
                <label for="annee_publication">Année de publication :</label>

                <input type="number" id="annee_publication" name="annee_publication"
                    value="<?= htmlspecialchars((string) $anneePublication) ?>" min="0">
            </div>

            <div class="form-group">
                <label for="nombre_exemplaires">Nombre d'exemplaires :</label>

                <input type="number" id="nombre_exemplaires" name="nombre_exemplaires"
                    value="<?= htmlspecialchars((string) $nombreExemplaires) ?>" min="0" required>
            </div>

            <button type="submit">Ajouter l'ouvrage</button>

        </form>

    </details>

</section>


<!-- SEARCH -->

<section class="search-section">

    <h2>Rechercher un ouvrage</h2>

    <form method="GET" action="index.php">

        <input type="text" name="titre" placeholder="Rechercher par titre ou auteur..."
            value="<?= htmlspecialchars($searchTitre) ?>">

        <button type="submit">Rechercher</button>

    </form>

</section>


<h2>Liste des ouvrages</h2>

<table>

    <thead>
        <tr>
            <th>ID</th>
            <th>Titre</th>
            <th>Auteur</th>
            <th>ISBN</th>
            <th>Exemplaires</th>
            <th>Catégories</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>

        <?php if (empty($ouvrages)): ?>

            <tr>
                <td colspan="7">Aucun ouvrage trouvé.</td>
            </tr>

        <?php else: ?>

            <?php foreach ($ouvrages as $ouvrage): ?>

                <tr>

                    <td><?= htmlspecialchars($ouvrage['id']) ?></td>

                    <td><?= htmlspecialchars($ouvrage['titre']) ?></td>

                    <td><?= htmlspecialchars($ouvrage['auteur']) ?></td>

                    <td><?= htmlspecialchars($ouvrage['isbn']) ?></td>

                    <td><?= htmlspecialchars($ouvrage['nombre_exemplaires']) ?></td>

                    <td><?= htmlspecialchars($ouvrage['categories']) ?></td>

                    <td>

                        <a href="edit.php?id=<?= htmlspecialchars($ouvrage['id']) ?>" class="btn btn-secondary">
                            Modifier
                        </a>

                        <form method="POST" action="delete.php"
                            onsubmit="return confirm('Voulez-vous vraiment supprimer cet ouvrage ?')">

                            <input type="hidden" name="id" value="<?= htmlspecialchars($ouvrage['id']) ?>">

                            <button type="submit" class="btn-danger">
                                Supprimer
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php endif; ?>

    </tbody>

</table>

<?php require_once __DIR__ . '/view/footer.php'; ?>

