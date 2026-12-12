<?php
require_once 'config.php';
requireLogin();

$user = $_SESSION['user'];
$message = '';

if (!is_dir(__DIR__ . '/uploads')) {
    mkdir(__DIR__ . '/uploads', 0775, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matiereId = (int)($_POST['matiere_id'] ?? 1);
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu_texte'] ?? '');
    $categorie = ($user['role'] === 'prof') ? ($_POST['categorie'] ?? 'Cours_Prof') : 'Partage_Etudiant';
    $nomFichier = null;

    if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['fichier_pdf']['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $nomFichier = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['fichier_pdf']['name']);
            move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], __DIR__ . '/uploads/' . $nomFichier);
        }
    }

    if ($titre !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO documents (matiere_id, auteur_id, titre, categorie, nom_fichier, contenu_texte)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$matiereId, $user['id'], $titre, $categorie, $nomFichier, $contenu]);
        $message = "Document publié avec succès !";
    }
}

$matieres = $pdo->query("SELECT * FROM matieres")->fetchAll();
$documents = $pdo->query("
    SELECT d.*, m.code AS matiere_code, m.titre AS matiere_titre, u.nom, u.prenom, u.role AS auteur_role
    FROM documents d
    JOIN matieres m ON d.matiere_id = m.id
    JOIN users u ON d.auteur_id = u.id
    ORDER BY d.date_ajout DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>eCampus - Cours, TD & Partage Étudiant</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">🎓 eCampus<span>LMS</span></div>
        <div class="nav-links">
            <a href="dashboard.php">Tableau de bord & Notes</a>
            <a href="cours.php" class="active">Cours, TD & Entraide</a>
        </div>
        <div class="nav-user">
            <span><?= e($user['prenom'] . ' ' . $user['nom']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-outline">Déconnexion</a>
        </div>
    </nav>

    <main class="container">
        <?php if ($message): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>

        <section class="card">
            <h2><?= $user['role'] === 'prof' ? 'Déposer un Cours ou un TD (PDF / Fiche)' : 'Partager mes notes de cours / PDF avec la promo' ?></h2>
            <form method="post" enctype="multipart/form-data" class="stack-form">
                <div class="grid-2">
                    <label>Matière :
                        <select name="matiere_id" required>
                            <?php foreach ($matieres as $m): ?>
                                <option value="<?= $m['id'] ?>">[<?= e($m['code']) ?>] <?= e($m['titre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <?php if ($user['role'] === 'prof'): ?>
                        <label>Type de support :
                            <select name="categorie">
                                <option value="Cours_Prof">Cours Magistral (Prof)</option>
                                <option value="TD_Prof">Sujet / Correction de TD (Prof)</option>
                            </select>
                        </label>
                    <?php endif; ?>
                </div>

                <label>Titre du document :
                    <input type="text" name="titre" required placeholder="Ex: Fiche révision PHP PDO & Sessions">
                </label>

                <label>Fichier PDF (optionnel) :
                    <input type="file" name="fichier_pdf" accept="application/pdf">
                </label>

                <label>Résumé / Notes de cours :
                    <textarea name="contenu_texte" rows="3" placeholder="Écris ici tes explications, formules ou points clés..."></textarea>
                </label>

                <button type="submit" class="btn btn-primary">Publier le document</button>
            </form>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Bibliothèque de Cours & Fiches Étudiants</h2>
                <div class="filter-buttons">
                    <button type="button" class="btn btn-sm btn-outline filter-btn active" data-filter="all">Tout</button>
                    <button type="button" class="btn btn-sm btn-outline filter-btn" data-filter="Cours_Prof">Cours Prof</button>
                    <button type="button" class="btn btn-sm btn-outline filter-btn" data-filter="TD_Prof">TD Prof</button>
                    <button type="button" class="btn btn-sm btn-outline filter-btn" data-filter="Partage_Etudiant">Partages Étudiants</button>
                </div>
            </div>

            <div class="docs-grid">
                <?php foreach ($documents as $doc): ?>
                    <article class="doc-card" data-category="<?= e($doc['categorie']) ?>">
                        <div class="doc-top">
                            <span class="badge badge-code"><?= e($doc['matiere_code']) ?></span>
                            <span class="badge <?= $doc['categorie'] === 'Partage_Etudiant' ? 'badge-student' : 'badge-prof' ?>">
                                <?= $doc['categorie'] === 'Cours_Prof' ? 'Cours Prof' : ($doc['categorie'] === 'TD_Prof' ? 'TD Prof' : 'Note Étudiant') ?>
                            </span>
                        </div>
                        <h3><?= e($doc['titre']) ?></h3>
                        <p class="doc-meta">Par <strong><?= e($doc['prenom'] . ' ' . $doc['nom']) ?></strong> • <?= date('d/m/Y', strtotime($doc['date_ajout'])) ?></p>
                        <?php if ($doc['contenu_texte']): ?>
                            <p class="doc-body"><?= nl2br(e($doc['contenu_texte'])) ?></p>
                        <?php endif; ?>
                        <?php if ($doc['nom_fichier']): ?>
                            <a href="uploads/<?= e($doc['nom_fichier']) ?>" target="_blank" class="btn btn-sm btn-secondary">📄 Ouvrir le PDF</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <script src="js/app.js"></script>
</body>
</html>