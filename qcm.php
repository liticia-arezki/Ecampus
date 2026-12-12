<?php
require_once 'config.php';
requireLogin();

$user = $_SESSION['user'];
$evalId = (int)($_GET['id'] ?? 0);

$stmtEval = $pdo->prepare("
    SELECT e.*, m.titre AS matiere_titre
    FROM evaluations e
    JOIN matieres m ON e.matiere_id = m.id
    WHERE e.id = ? AND e.type_eval = 'QCM'
");
$stmtEval->execute([$evalId]);
$eval = $stmtEval->fetch();

if (!$eval) {
    header("Location: dashboard.php");
    exit;
}

$stmtQ = $pdo->prepare("SELECT * FROM qcm_questions WHERE evaluation_id = ?");
$stmtQ->execute([$evalId]);
$questions = $stmtQ->fetchAll();

$resultat = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && count($questions) > 0) {
    $reponsesUser = $_POST['rep'] ?? [];
    $bonnes = 0;

    foreach ($questions as $q) {
        $qid = $q['id'];
        if (isset($reponsesUser[$qid]) && $reponsesUser[$qid] === $q['bonne_reponse']) {
            $bonnes++;
        }
    }

    $noteSur20 = round(($bonnes / count($questions)) * 20, 2);
    $commentaire = "QCM validé en ligne ($bonnes/" . count($questions) . " bonnes réponses)";

    $stmtSave = $pdo->prepare("
        INSERT INTO notes (etudiant_id, evaluation_id, note, commentaire_prof)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire_prof = VALUES(commentaire_prof), date_passage = NOW()
    ");
    $stmtSave->execute([$user['id'], $evalId, $noteSur20, $commentaire]);

    $resultat = [
        'bonnes' => $bonnes,
        'total' => count($questions),
        'note' => $noteSur20,
        'reponses' => $reponsesUser
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>QCM - <?= e($eval['titre']) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">🎓 eCampus<span>LMS</span></div>
        <div class="nav-links">
            <a href="dashboard.php">← Retour au tableau de bord</a>
        </div>
    </nav>

    <main class="container">
        <section class="card">
            <div class="card-header">
                <div>
                    <span class="badge badge-code"><?= e($eval['matiere_titre']) ?></span>
                    <h1><?= e($eval['titre']) ?></h1>
                </div>
                <?php if (!$resultat): ?>
                    <div class="timer-box">Temps restant : <span id="qcmTimer">05:00</span></div>
                <?php endif; ?>
            </div>

            <?php if ($resultat): ?>
                <div class="alert alert-success">
                    <strong>QCM terminé !</strong> Tu as obtenu <strong><?= $resultat['bonnes'] ?> / <?= $resultat['total'] ?></strong>, soit une note de <strong><?= number_format($resultat['note'], 2) ?> / 20</strong>. Ta moyenne et ton classement ont été mis à jour.
                </div>
                <a href="dashboard.php" class="btn btn-primary">Voir mon nouveau classement</a>
            <?php else: ?>
                <form method="post" id="qcmForm" class="stack-form">
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="question-block">
                            <h3>Question <?= $index + 1 ?> : <?= e($q['question']) ?></h3>
                            <label class="radio-option"><input type="radio" name="rep[<?= $q['id'] ?>]" value="A" required> A) <?= e($q['choix_a']) ?></label>
                            <label class="radio-option"><input type="radio" name="rep[<?= $q['id'] ?>]" value="B"> B) <?= e($q['choix_b']) ?></label>
                            <label class="radio-option"><input type="radio" name="rep[<?= $q['id'] ?>]" value="C"> C) <?= e($q['choix_c']) ?></label>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary">Valider mes réponses</button>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <script src="js/app.js"></script>
</body>
</html>