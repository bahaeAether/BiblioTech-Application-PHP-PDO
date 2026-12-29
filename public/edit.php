<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

$pdo = require_once __DIR__ . '/../config/database.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    exit('ID invalide.');
}


$sql = "SELECT * FROM ouvrage WHERE id = :id";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id' => $id
]);

$ouvrage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ouvrage) {
    header('Location: index.php?error=1');
    exit;
}


$sql = "SELECT * FROM categorie ORDER BY libelle";

$stmt = $pdo->query($sql);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


$sql = "SELECT categorie_id
        FROM ouvrage_categorie
        WHERE ouvrage_id = :id";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id' => $id
]);

$selectedCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);



$titre = $ouvrage['titre'];
$auteur = $ouvrage['auteur'];
$isbn = $ouvrage['isbn'];
$anneePublication = $ouvrage['annee_publication'];
$nombreExemplaires = $ouvrage['nombre_exemplaires'];

$error = '';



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

            $sql = "UPDATE ouvrage
                    SET titre = :titre,
                        auteur = :auteur,
                        isbn = :isbn,
                        annee_publication = :annee_publication,
                        nombre_exemplaires = :nombre_exemplaires
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'id' => $id,
                'titre' => $titre,
                'auteur' => $auteur,
                'isbn' => $isbn,
                'annee_publication' => $anneePublication,
                'nombre_exemplaires' => $nombreExemplaires
            ]);


            $sql = "DELETE FROM ouvrage_categorie
                    WHERE ouvrage_id = :ouvrage_id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'ouvrage_id' => $id
            ]);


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
                    'ouvrage_id' => $id,
                    'categorie_id' => $categorieId
                ]);
            }


            $pdo->commit();

            header('Location: index.php?success=2');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23505') {

                $error = 'Cet ISBN existe déjà dans le catalogue.';

            } else {

                $error = "Une erreur est survenue lors de la modification de l'ouvrage.";
            }
        }
    }
}

?>

<?php
$pageTitle = 'Modifier un ouvrage';
require_once __DIR__ . '/view/header.php';
?>

<h1>Modifier un ouvrage</h1>

<?php if ($error !== ''): ?>

    <p class="message-error">
        <?= htmlspecialchars($error) ?>
    </p>

<?php endif; ?>


<section class="form-card">

    <form method="POST" action="">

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

            <label for="annee_publication">Année de publication :</label>

            <input type="number" id="annee_publication" name="annee_publication"
                value="<?= htmlspecialchars((string) $anneePublication) ?>" min="0">

        </div>


        <div class="form-group">

            <label for="nombre_exemplaires">Nombre d'exemplaires :</label>

            <input type="number" id="nombre_exemplaires" name="nombre_exemplaires"
                value="<?= htmlspecialchars((string) $nombreExemplaires) ?>" min="0" required>

        </div>



        <div class="form-group">
            <label>Catégories :</label>

            <div class="category-options">
                <?php foreach ($categories as $categorie): ?>
                    <label class="checkbox-label">
                        <input
                            type="checkbox"
                            name="categories[]"
                            value="<?= htmlspecialchars($categorie['id']) ?>"
                            <?php if (in_array($categorie['id'], $selectedCategories)): ?>
                                checked
                            <?php endif; ?>
                        >
                        <span><?= htmlspecialchars($categorie['libelle']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>



        <button type="submit">
            Enregistrer les modifications
        </button>

        <a href="index.php" class="btn btn-secondary">
            Retour au catalogue
        </a>

    </form>

</section>

<?php require_once __DIR__ . '/view/footer.php'; ?>

