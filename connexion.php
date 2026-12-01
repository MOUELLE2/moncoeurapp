<?php
session_start();
require 'db.php';

// Les quatre profils proposés par les boutons
$roles = [
    'patient'        => 'Patient',
    'employe'        => 'Employé',
    'medecin'        => 'Médecin',
    'administrateur' => 'Administrateur',
];

// Page d'arrivée de chaque rôle (à remplacer quand les pages existent)
$destinations = array_fill_keys(array_keys($roles), 'dashboard/dashboard.php');
$destinations['medecin'] = 'dashboard_Medecin.php';

// Déjà connecté : on renvoie vers sa page
if (isset($_SESSION['id'], $_SESSION['role'])) {
    header('Location: ' . ($destinations[$_SESSION['role']] ?? 'dashboard/dashboard.php'));
    exit;
}

// Bouton choisi (adresse ?role=medecin, ou champ caché du formulaire)
$choisi = $_POST['role_choisi'] ?? $_GET['role'] ?? 'patient';
if (!isset($roles[$choisi])) {
    $choisi = 'patient';
}

$erreur = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mdp   = $_POST['mot_de_passe'] ?? '';

    $st = $pdo->prepare(
        "SELECT u.id, u.nom, u.mot_de_passe, u.doit_changer_mdp,
                (a.id IS NOT NULL) AS est_admin,
                (m.id IS NOT NULL) AS est_medecin,
                e.poste            AS poste_employe,
                (p.id IS NOT NULL) AS est_patient
         FROM utilisateur u
         LEFT JOIN administrateur a ON a.id = u.id
         LEFT JOIN medecin        m ON m.id = u.id
         LEFT JOIN employe        e ON e.id = u.id
         LEFT JOIN patient        p ON p.id = u.id
         WHERE u.email = ?"
    );
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || !password_verify($mdp, $u['mot_de_passe'])) {
        $erreur = "Email ou mot de passe incorrect";
    } else {
        // Le vrai rôle vient de la base de données
        if ($u['est_admin'])                  { $role = 'administrateur'; }
        elseif ($u['est_medecin'])            { $role = 'medecin'; }
        elseif ($u['poste_employe'] !== null) { $role = 'employe'; }
        elseif ($u['est_patient'])            { $role = 'patient'; }
        else                                  { $role = ''; }

        // Le bouton choisi doit correspondre au vrai rôle
        if ($role === '' || $role !== $choisi) {
            $erreur = "Email ou mot de passe incorrect";
        } else {
            session_regenerate_id(true);
            $_SESSION['id']    = (int) $u['id'];
            $_SESSION['nom']   = $u['nom'];
            $_SESSION['role']  = $role;
            $_SESSION['poste'] = $u['poste_employe'];

            if ($u['doit_changer_mdp']) {
                header('Location: changer_mdp.php');
                exit;
            }
            header('Location: ' . ($destinations[$role] ?? 'dashboard/dashboard.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Cabinet Médical</title>
    <link rel="stylesheet" href="commun.css">
    <link rel="stylesheet" href="connexion.css">
</head>
<body>
    <?php require 'menu.php'; ?>

    <div class="card">
        <h1>Connexion au portail</h1>
        <div class="sub">Sélectionnez votre profil</div>

        <div class="roles">
            <?php foreach ($roles as $cle => $libelle): ?>
                <a href="connexion.php?role=<?= e($cle) ?>"
                   class="<?= $cle === $choisi ? 'active' : '' ?>"><?= e($libelle) ?></a>
            <?php endforeach; ?>
        </div>

        <h3 style="text-align:center; color:#1e3a8a;">Connexion (<?= e($roles[$choisi]) ?>)</h3>

        <?php if (isset($_GET['inscrit'])): ?>
            <p style="color:#0a7a3d; text-align:center;">
                Votre compte a été créé. Vous pouvez vous connecter.
            </p>
        <?php endif; ?>

        <?php if ($erreur !== ''): ?>
            <p style="color:#b00020; text-align:center;"><?= e($erreur) ?></p>
        <?php endif; ?>

        <form method="post" action="connexion.php">
            <input type="hidden" name="role_choisi" value="<?= e($choisi) ?>">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="ex: nom@cabinet.cm"
                   value="<?= e($email) ?>" required>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>

            <button type="submit">Se connecter comme <?= e($roles[$choisi]) ?></button>
        </form>

        <div class="option">
            <span>Pas encore de compte ?</span>
            <a href="inscription.php">S'inscrire</a>
        </div>
    </div>
</body>
</html>
