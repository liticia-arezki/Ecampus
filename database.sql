CREATE DATABASE IF NOT EXISTS ecampus_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecampus_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    prenom VARCHAR(80) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('etudiant', 'prof') NOT NULL DEFAULT 'etudiant',
    remarque_generale TEXT NULL
);

CREATE TABLE matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL,
    titre VARCHAR(120) NOT NULL,
    coefficient DECIMAL(3,1) NOT NULL DEFAULT 1.0,
    prof_id INT NOT NULL,
    FOREIGN KEY (prof_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matiere_id INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    type_eval ENUM('QCM', 'Controle') NOT NULL DEFAULT 'QCM',
    coefficient DECIMAL(3,1) NOT NULL DEFAULT 1.0,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE
);

CREATE TABLE qcm_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT NOT NULL,
    question TEXT NOT NULL,
    choix_a VARCHAR(255) NOT NULL,
    choix_b VARCHAR(255) NOT NULL,
    choix_c VARCHAR(255) NOT NULL,
    bonne_reponse ENUM('A', 'B', 'C') NOT NULL,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE
);

CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    evaluation_id INT NOT NULL,
    note DECIMAL(4,2) NOT NULL,
    commentaire_prof VARCHAR(255) NULL,
    date_passage DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_eval_etudiant (etudiant_id, evaluation_id),
    FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE
);

CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matiere_id INT NOT NULL,
    auteur_id INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    categorie ENUM('Cours_Prof', 'TD_Prof', 'Partage_Etudiant') NOT NULL,
    nom_fichier VARCHAR(255) NULL,
    contenu_texte TEXT NULL,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    FOREIGN KEY (auteur_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO users (nom, prenom, email, password_hash, role, remarque_generale) VALUES
('Dupont', 'Marc', 'prof@ecampus.fr', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeF4x.2Z6P5jQ8z3E5nK7F5d8sK6V8e1S', 'prof', NULL),
('Martin', 'Lina', 'lina@ecampus.fr', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeF4x.2Z6P5jQ8z3E5nK7F5d8sK6V8e1S', 'etudiant', 'Très bon investissement en TP et en PHP/SQL. Continue ainsi !'),
('Bernard', 'Yanis', 'yanis@ecampus.fr', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeF4x.2Z6P5jQ8z3E5nK7F5d8sK6V8e1S', 'etudiant', 'Résultats solides, pense à bien relire les requêtes SQL avec jointures.'),
('Petit', 'Chloé', 'chloe@ecampus.fr', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeF4x.2Z6P5jQ8z3E5nK7F5d8sK6V8e1S', 'etudiant', 'Des progrès encourageants, refais les QCM d’entraînement.'),
('Moreau', 'Lucas', 'lucas@ecampus.fr', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeF4x.2Z6P5jQ8z3E5nK7F5d8sK6V8e1S', 'etudiant', 'Travail régulier, attention aux formulaires POST/GET.');

INSERT INTO matieres (code, titre, coefficient, prof_id) VALUES
('WEB-101', 'Développement Web (HTML / CSS / JS)', 2.0, 1),
('PHP-202', 'Programmation Serveur PHP & MySQL', 3.0, 1),
('SYS-303', 'Architecture Web & Docker', 1.5, 1);

INSERT INTO evaluations (matiere_id, titre, type_eval, coefficient) VALUES
(1, 'QCM 1 : HTML5, CSS3 & DOM JavaScript', 'QCM', 1.0),
(2, 'QCM 2 : Formulaires GET/POST, Sessions & PDO', 'QCM', 1.0),
(2, 'Contrôle Continu : Application Station Météo', 'Controle', 2.0),
(3, 'Contrôle : Conteneurs Docker & Apache', 'Controle', 1.5);

INSERT INTO qcm_questions (evaluation_id, question, choix_a, choix_b, choix_c, bonne_reponse) VALUES
(1, 'Quelle balise HTML permet de créer un formulaire ?', '<input>', '<form>', '<fieldset>', 'B'),
(1, 'En CSS, quelle propriété permet d’activer Flexbox ?', 'display: flex;', 'position: flex;', 'align: flex;', 'A'),
(1, 'En JavaScript, comment sélectionne-t-on un élément par son id ?', 'document.querySelectorAll()', 'document.getElementById()', 'window.selectId()', 'B'),
(2, 'Où apparaissent les données envoyées avec method="get" ?', 'Dans la barre d’adresse (URL)', 'Uniquement dans la base SQL', 'Nulle part, elles sont supprimées', 'A'),
(2, 'Quelle superglobale PHP récupère un formulaire envoyé en POST ?', '$_GET', '$_SESSION', '$_POST', 'C'),
(2, 'Pourquoi utilise-t-on htmlspecialchars() à l’affichage ?', 'Pour accélérer MySQL', 'Pour éviter les failles XSS', 'Pour rediriger la page', 'B');

INSERT INTO notes (etudiant_id, evaluation_id, note, commentaire_prof) VALUES
(2, 1, 18.00, 'Excellente maîtrise du HTML/CSS'),
(2, 2, 16.50, 'Très bien sur les sessions PHP'),
(2, 3, 17.00, 'Code propre et redirections fonctionnelles'),
(3, 1, 15.00, 'Bon travail'),
(3, 3, 14.50, 'Attention à la validation des entrées'),
(4, 1, 13.00, 'Ensemble correct'),
(4, 2, 14.00, 'En progression'),
(5, 1, 11.50, 'Revoir les sélecteurs CSS'),
(5, 3, 12.50, 'Fonctionnel mais manque de commentaires');

INSERT INTO documents (matiere_id, auteur_id, titre, categorie, contenu_texte) VALUES
(1, 1, 'Cours Complet : Structure HTML5 & Flexbox', 'Cours_Prof', 'Rappel : Toujours structurer avec <header>, <main>, <section> et <footer>. Utilisez Flexbox pour aligner vos cartes.'),
(2, 1, 'TD 4 : Formulaires PHP, Fichiers et Redirections', 'TD_Prof', 'Ne jamais afficher de HTML avant header("Location: ..."). Toujours fermer vos fichiers avec fclose().'),
(2, 2, 'Fiche de révision PDO & Requêtes Préparées (Lina)', 'Partage_Etudiant', 'Astuce : Utilisez $stmt =$pdo->prepare("SELECT * FROM users WHERE email = ?"); $stmt->execute([$email]); pour sécuriser vos requêtes.');