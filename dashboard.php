<?php
require_once 'config.php';
requireLogin();

$user = $_SESSION['user'];
$message = '';

if ($user['role'] === 'prof' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'ajouter_note') {
        $etudiantId = (int)$_POST['etudiant_id'];
        $evalId = (int)$_POST['evaluation_id'];
        $noteVal = max(0, min(20, (float)$_POST['note']));
        $comm = trim($_POST['commentaire'] ?? '');

        $stmt = $pdo->prepare("
            INSERT INTO notes (etudiant_id, evaluation_id, note, commentaire_prof)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire_prof = VALUES(commentaire_prof), date_passage = NOW()
        ");
        $stmt->execute([$etudiantId, $evalId, $noteVal, $comm]);
        $message = "Note enregistrée et classement mis à jour.";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'maj_remarque') {
        $etudiantId = (int)$_POST['etudiant_id'];
        $remarque = trim($_POST['remarque_generale'] ?? '');
        $stmt = $pdo->prepare("UPDATE users SET remarque_generale = ? WHERE id = ? AND role = 'etudiant'");
        $stmt->execute([$remarque, $etudiantId]);
        $message = "Remarque pédagogique mise à jour.";
    }
}

$etudiants = $pdo->query("SELECT id, nom, prenom, email, remarque_generale FROM users WHERE role = 'etudiant'")->fetchAll();

$stmtMoy = $pdo->prepare("
    SELECT SUM(n.note * e.coefficient) / SUM(e.coefficient) AS moyenne
    FROM notes n
    JOIN evaluations e ON n.evaluation_id = e.id
    WHERE n.etudiant_id = ?
");

$classement = [];
foreach ($etudiants as $etu) {
    $stmtMoy->execute([$etu['id']]);
    $res = $stmtMoy->fetch();
    $moyenne = $res && $res['moyenne'] !== null ? round((float)$res['moyenne'], 2) : null;
    $classement[] = [
        'id' => $etu['id'],
        'nom' => $etu['nom'],
        'prenom' => $etu['prenom'],
        'email' => $etu['email'],
        'remarque_generale' => $etu['remarque_generale'],
        'moyenne' => $moyenne
    ];
}

usort($classement, function ($a, $b) {
    return ($b['moyenne'] ?? -1) <=> ($a['moyenne'] ?? -1);
});

$monRang = null;
$maMoyenne = null;
$totalEtudiants = count($classement);

foreach ($classement as $index => &$item) {
    $item['rang'] = $index + 1;
    if ($item['id'] === $user['id']) {
        $monRang = $item['rang'];
        $maMoyenne = $item['moyenne'];
        $user['remarque_generale'] = $item['remarque_generale'];
    }
}
unset($item);

$evaluations = $pdo->query("
    SELECT e.*, m.code AS matiere_code, m.titre AS matiere_titre
    FROM evaluations e
    JOIN matieres m ON e.matiere_id = m.id
    ORDER BY m.id, e.id
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eCampus - Tableau de bord</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">🎓 eCampus<span>LMS</span></div>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Tableau de bord & Notes</a>
            <a href="cours.php">Cours, TD & Entraide</a>
        </div>
        <div class="nav-user">
            <span><?= e($user['prenom'] . ' ' . $user['nom']) ?> (<strong><?= $user['role'] === 'prof' ? 'Professeur' : 'Étudiant' ?></strong>)</span>
            <a href="logout.php" class="btn btn-sm btn-outline">Déconnexion</a>
        </div>
    </nav>

    <main class="container">
        <?php if ($message): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>

        <?php if ($user['role'] === 'etudiant'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Moyenne Générale</h3>
                    <div class="stat-value"><?= $maMoyenne !== null ? number_format($maMoyenne, 2) . ' / 20' : 'N/A' ?></div>
                    <p class="stat-hint">Calculée avec coefficients</p>
                </div>
                <div class="stat-card">
                    <h3>Classement Promo</h3>
                    <div class="stat-value"><?= $monRang ?><sup><?= $monRang === 1 ? 'er' : 'e' ?></sup> / <?= $totalEtudiants ?></div>
                    <p class="stat-hint">Les notes des autres étudiants restent confidentielles</p>
                </div>
                <div class="stat-card stat-remark">
                    <h3>Remarque du Professeur</h3>
                    <p class="remark-text">« <?= e($user['remarque_generale'] ?: 'Aucune remarque pour le moment.') ?> »</p>
                </div>
            </div>

            <section class="card">
                <div class="card-header">
                    <h2>Mes Évaluations, QCM & Contrôles</h2>
                    <input type="text" id="searchInput" class="search-box" placeholder="Filtrer par matière ou titre...">
                </div>
                <table class="data-table" id="notesTable">
                    <thead>
                        <tr>
                            <th>Matière</th>
                            <th>Évaluation</th>
                            <th>Type</th>
                            <th>Coeff.</th>
                            <th>Ma Note</th>
                            <th>Appréciation</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmtNoteEtu = $pdo->prepare("SELECT * FROM notes WHERE etudiant_id = ? AND evaluation_id = ?");
                        foreach ($evaluations as $ev):
                            $stmtNoteEtu->execute([$user['id'], $ev['id']]);
                            $maNote = $stmtNoteEtu->fetch();
                        ?>
                        <tr>
                            <td><span class="badge badge-code"><?= e($ev['matiere_code']) ?></span> <?= e($ev['matiere_titre']) ?></td>
                            <td><strong><?= e($ev['titre']) ?></strong></td>
                            <td><span class="badge <?= $ev['type_eval'] === 'QCM' ? 'badge-qcm' : 'badge-ctrl' ?>"><?= e($ev['type_eval']) ?></span></td>
                            <td><?= e((string)$ev['coefficient']) ?></td>
                            <td>
                                <?php if ($maNote): ?>
                                    <span class="score-pill <?= $maNote['note'] >= 10 ? 'pass' : 'fail' ?>">
                                        <?= number_format((float)$maNote['note'], 2) ?> / 20
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Non passé</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($maNote['commentaire_prof'] ?? '—') ?></td>
                            <td>
                                <?php if ($ev['type_eval'] === 'QCM'): ?>
                                    <a href="qcm.php?id=<?= $ev['id'] ?>" class="btn btn-sm btn-primary">
                                        <?= $maNote ? 'Refaire le QCM' : 'Passer le QCM' ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Noté par le prof</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

        <?php else: ?>
            <div class="grid-2">
                <section class="card">
                    <h2>Saisir / Modifier une Note</h2>
                    <form method="post" class="stack-form">
                        <input type="hidden" name="action" value="ajouter_note">
                        <label>Étudiant :
                            <select name="etudiant_id" required>
                                <?php foreach ($etudiants as $etu): ?>
                                    <option value="<?= $etu['id'] ?>"><?= e($etu['nom'] . ' ' . $etu['prenom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Évaluation (QCM ou Contrôle) :
                            <select name="evaluation_id" required>
                                <?php foreach ($evaluations as $ev): ?>
                                    <option value="<?= $ev['id'] ?>">[<?= e($ev['matiere_code']) ?>] <?= e($ev['titre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Note (/20) :
                            <input type="number" name="note" step="0.25" min="0" max="20" required placeholder="15.5">
                        </label>
                        <label>Commentaire sur l'évaluation :
                            <input type="text" name="commentaire" placeholder="Ex: Bon travail sur les requêtes SQL">
                        </label>
                        <button type="submit" class="btn btn-primary">Enregistrer la note</button>
                    </form>
                </section>

                <section class="card">
                    <h2>Mettre à jour la Remarque Générale</h2>
                    <form method="post" class="stack-form">
                        <input type="hidden" name="action" value="maj_remarque">
                        <label>Étudiant :
                            <select name="etudiant_id" required>
                                <?php foreach ($etudiants as $etu): ?>
                                    <option value="<?= $etu['id'] ?>"><?= e($etu['nom'] . ' ' . $etu['prenom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Remarque affichée sur le bulletin :
                            <textarea name="remarque_generale" rows="4" required placeholder="Appréciation globale du semestre..."></textarea>
                        </label>
                        <button type="submit" class="btn btn-secondary">Enregistrer la remarque</button>
                    </form>
                </section>
            </div>

            <section class="card">
                <div class="card-header">
                    <h2>Classement Général de la Promotion & Détail des Notes</h2>
                    <input type="text" id="searchInput" class="search-box" placeholder="Rechercher un étudiant...">
                </div>
                <table class="data-table" id="notesTable">
                    <thead>
                        <tr>
                            <th>Rang</th>
                            <th>Nom & Prénom</th>
                            <th>Moyenne Générale</th>
                            <th>Détail des Notes</th>
                            <th>Remarque Générale</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmtDetails = $pdo->prepare("
                            SELECT n.note, e.titre
                            FROM notes n
                            JOIN evaluations e ON n.evaluation_id = e.id
                            WHERE n.etudiant_id = ?
                        ");
                        foreach ($classement as $etu):
                            $stmtDetails->execute([$etu['id']]);
                            $sesNotes = $stmtDetails->fetchAll();
                        ?>
                        <tr>
                            <td><strong>#<?= $etu['rang'] ?></strong></td>
                            <td><?= e($etu['nom'] . ' ' . $etu['prenom']) ?><br><small class="text-muted"><?= e($etu['email']) ?></small></td>
                            <td>
                                <span class="score-pill <?= ($etu['moyenne'] ?? 0) >= 10 ? 'pass' : 'fail' ?>">
                                    <?= $etu['moyenne'] !== null ? number_format($etu['moyenne'], 2) . ' / 20' : 'Aucune note' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($sesNotes): ?>
                                    <ul class="mini-notes">
                                        <?php foreach ($sesNotes as $sn): ?>
                                            <li><?= e($sn['titre']) ?> : <strong><?= number_format((float)$sn['note'], 2) ?>/20</strong></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($etu['remarque_generale'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
    </main>

    <script src="js/app.js"></script>
</body>
</html>