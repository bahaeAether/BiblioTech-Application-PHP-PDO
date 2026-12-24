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
    header("Location: index.php?error=1");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $anneePublication = $_POST['annee_publication'] ?? null;
    $nombreExemplaires = $_POST['nombre_exemplaires'] ?? '';

    if ($titre === '' || $auteur === '' || $isbn === '') {
        $error = 'Le titre, l’auteur et l’ISBN sont obligatoires.';
    }

    if ($anneePublication !== null && $anneePublication !== '') {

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
            $sql = "UPDATE ouvrage
            SET titre = :titre,
                auteur = :auteur,
                isbn = :isbn,
                annee_publication = :annee_publication,
                nombre_exemplaires = :nombre_exemplaires
            WHERE id = :id
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'id' => $id,
                'titre' => $titre,
                'auteur' => $auteur,
                'isbn' => $isbn,
                'annee_publication' => $anneePublication,
                'nombre_exemplaires' => $nombreExemplaires
            ]);

            header('Location: index.php?success=2');
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === '23505') {
                $error = 'Cet ISBN existe déjà dans le catalogue.';
            }
            else {
                $error = "un erreur est servenu lors de la modification d'ouvrage";
            }
        }
    }
}

?>

<h1>Modifier un ouvrage</h1>

<?php if ($error !== ''): ?>
    <p style="color: red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST" action="">

    <div>
        <label for="titre">Titre :</label>
        <input type="text" id="titre" name="titre" value="<?= htmlspecialchars($ouvrage['titre']) ?>" required>
    </div>

    <div>
        <label for="auteur">Auteur :</label>
        <input type="text" id="auteur" name="auteur" value="<?= htmlspecialchars($ouvrage['auteur']) ?>" required>
    </div>

    <div>
        <label for="isbn">ISBN :</label>
        <input type="text" id="isbn" name="isbn" value="<?= htmlspecialchars($ouvrage['isbn']) ?>" required>
    </div>

    <div>
        <label for="annee_publication">Année de publication :</label>
        <input type="number" id="annee_publication" name="annee_publication"
            value="<?= htmlspecialchars((string) $ouvrage['annee_publication']) ?>">
    </div>

    <div>
        <label for="nombre_exemplaires">Nombre d'exemplaires :</label>
        <input type="number" id="nombre_exemplaires" name="nombre_exemplaires"
            value="<?= htmlspecialchars((string) $ouvrage['nombre_exemplaires']) ?>" min="0" required>
    </div>

    <button type="submit">Enregistrer les modifications</button>

</form>

<a href="index.php">Retour au catalogue</a>
