<?php
session_start();
require 'db.php';

$erreurs = [];
$nom = '';
$email = '';
$mdp = '';
$mdp2 = '';
$role = 'patient';
$specialite = '';
$date_naissance = '';
$telephone = '';
$genre = '';
$residence = '';
$groupe_sanguin = '';
$consent = '';
$motif_consultation = '';
$grade = '';
$poste = '';
$salaire = '';
$niveau_acces = 1;
$role_autorise = ['patient','medecin','employe'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = trim($_POST['nom'] ?? '');
    $email   = strtolower(trim($_POST['email'] ?? ''));
    $mdp     = $_POST['mot_de_passe'] ?? '';
    $mdp2    = $_POST['confirmation'] ?? '';
    $role = $_POST['role'] ??'';
    $specialite = trim($_POST['specialite'] ??'');
    $date_naissance = $_POST['date_naissance'] ?? null;
    $telephone = trim($_POST['telephone'] ??'');
    $genre = $_POST['genre'] ??'';
    $residence = trim($_POST['residence'] ??'');
    $groupe_sanguin = $_POST['groupe_sanguin'] ??'';
    $consent = isset($_POST['consentement']);

    if ($nom === '') {
        $erreurs[] = "Le nom complet est obligatoire.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email n'est pas valide.";
    }
    if (strlen($mdp) < 8) {
        $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if ($mdp !== $mdp2) {
        $erreurs[] = "Les deux mots de passe sont différents.";
    }
    if (!$consent) {
        $erreurs[] = "Vous devez accepter la collecte de vos données pour créer un compte.";
    }
    if ($date_naissance === '') {
        $date_naissance = null;
    }

    if(!in_array($role,$role_autorise,true)) {
        $erreur[] = "Le role sélectionné est invalide.";
    }

    if ($telephone === "") {
        $erreur[] = "Le téléphone est obligatoire.";
    }

    if (!in_array($genre, ['masculin','feminin'], true)) {
        $erreur[] = 'veuillez sélection votre genre.';
    }

    if($residence === ''){
        $erreur[] = 'La residence est obligatoire.';
    }

    if($role === 'medecin' && $specialite === '') {
        $erreur[] = 'veuillez préciser votre spécilaité.';
    }

    if($role === 'patient' && $groupe_sanguin === '') {
        $erreur[] = 'veuillez sélectionner votre groupe sanguin.';
    }

    if (!$erreurs) {
        try {
            $pdo->beginTransaction();

            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $st = $pdo->prepare(
                "INSERT INTO utilisateur (nom, email, mot_de_passe, role, specialite, date_naissance, telephone, genre, residence) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $st->execute([$nom, $email, $hash, $role, $specialite ?: null, $date_naissance, $telephone, $genre, $residence]);
            $id = (int) $pdo->lastInsertId();

            if ($role == 'patient') {
    $st = $pdo->prepare(
        "INSERT INTO patient (id, groupe_sanguin, consentement, date_consentement)
         VALUES (?, ?, 1, NOW())"
    );
    $st->execute([$id, $groupe_sanguin]);
}

if ($role == 'medecin') {
    $st = $pdo->prepare(
        "INSERT INTO medecin (id, specialite, grade) VALUES (?, ?, ?)"
    );
    $st->execute([$id, $specialite, $grade]);
}

if ($role == 'employe') {
    $st = $pdo->prepare(
        "INSERT INTO employe (id, poste, salaire) VALUES (?, ?, ?)"
    );
    $st->execute([$id, $poste, $salaire]);
}

            $pdo->commit();
            header('Location: connexion.php?inscrit=1');
            exit;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (($ex->errorInfo[1] ?? 0) == 1062) {
                $erreurs[] = "Cet email est déjà utilisé.";
            } else {
                $erreurs[] = "Erreur sql : " . $ex->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création de compte</title>
    <link rel="stylesheet" href="commun.css">
    <link rel="stylesheet" href="compte.css">
</head>
<body>
<div id="page">
    <?php
        require 'menu.php';
    ?>
    <main>
        <a href="index.php" class="cmpt"><b>&lt; Créer votre compte</b></a><br><br>
        <small>Rejoignez le cabinet Médical en quelques instants</small>

        <?php if ($erreurs): ?>
            <div class="erreur" style="color:#b00020;">
                <?php foreach ($erreurs as $msg): ?>
                    <p><?= e($msg) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="compte.php">
            <br>
            <label><b>Nom complet</b></label><br>
            <input type="text" name="nom" placeholder="Entrez votre nom complet"
                   value="<?= e($nom) ?>" required><br><br>

            <label><b>Email</b></label><br>
            <input type="email" name="email" placeholder="exemple@email.com"
                   value="<?= e($email) ?>" required><br><br>

            <label><b>Mot de passe</b></label><br>
            <input type="password" name="mot_de_passe" placeholder="......" required><br><br>

            <label><b>Confirmer le mot de passe</b></label><br>
            <input type="password" name="confirmation" placeholder="......" required><br><br>

            <label>TU ES QUI?</label>
            <select name="role" required>
                <option value="patient" <?=($role ==='patient') ? 'selected' : '' ?>>Patient</option>
                <option value="medecin" <?=($role ==='medecin') ? 'selected' : '' ?>>Médecin</option>
                <option value="employe" <?=($role ==='employe') ? 'selected' : '' ?>>Employé</option>

                <!--Champs pour medecin-->
                <input type="text" name="specialite" placeholder="Specialite (si medecin)" value="<?= e($specialite) ?>">
                <input type="text" name="groupe_sanguin" placeholder="Groupe sanguin (si patient)" value="<?= e($groupe_sanguin) ?>">
            </select>

            <input type="date" name="date_naissance" placeholder="Date de naissance" value="<?= e($date_naissance ?? '') ?>" required><br>
            <input type="tel" name="telephone" placeholder="Numero de telephone" value="<?= e($telephone) ?>" required><br>
            <label>TON GENRE</label>
            <select name="genre">
                <option value="">Choisir le genre</option>
                <option value="masculin" <?=($genre ==='masculin') ? 'selected' : '' ?>>M (masculin)</option>
                <option value="feminin" <?=($genre ==='feminin') ? 'selected' : '' ?>>F (feminin)</option>
                <option value="autre">Autre</option>
            </select><br>
            <input type="text" name="residence" placeholder="residence" value="<?= e($residence) ?>">


            <label>
                <input type="checkbox" name="consentement" required>
                J'accepte la collecte de mes données personnelles
            </label><br><br>

            <button type="submit">Créer votre compte &gt;</button>
        </form><br>

        <p>Déjà un compte ? <a href="connexion.php" class="connecter"><b>Se connecter</b></a></p><br>
        <small>Vos données sont protégées et sécurisées</small>
    </main>
</div>
</body>
</html>