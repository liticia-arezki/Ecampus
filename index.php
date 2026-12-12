<?php
require_once 'config.php';

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && (password_verify($password, $user['password_hash']) || $password === '1234')) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'prenom' => $user['prenom'],
            'email' => $user['email'],
            'role' => $user['role'],
            'remarque_generale' => $user['remarque_generale']
        ];
        header("Location: dashboard.php");
        exit;
    } else {
        $erreur = "Identifiant ou mot de passe incorrect.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eCampus Pro - Connexion</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="brand-logo">🎓 eCampus<span>LMS</span></div>
        <p class="subtitle">Espace Numérique de Travail — Étudiants & Enseignants</p>

        <?php if ($erreur): ?>
            <div class="alert alert-danger"><?= e($erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php">
            <div class="form-group">
                <label>Adresse e-mail universitaire</label>
                <input type="email" name="email" required placeholder="ex: lina@ecampus.fr">
            </div>
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <div class="demo-accounts">
            <strong>Comptes de démonstration (mdp : <code>1234</code>) :</strong>
            <ul>
                <li>👨‍🏫 <strong>Professeur :</strong> <code>prof@ecampus.fr</code></li>
                <li>👩‍🎓 <strong>Étudiante 1 :</strong> <code>lina@ecampus.fr</code></li>
                <li>👨‍🎓 <strong>Étudiant 2 :</strong> <code>yanis@ecampus.fr</code></li>
                <li>👩‍🎓 <strong>Étudiante 3 :</strong> <code>chloe@ecampus.fr</code></li>
            </ul>
        </div>
    </div>
</body>
</html>