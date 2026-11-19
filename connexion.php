<?php
session_start();
require 'db.php';

// Page d'arrivée de chaque rôle (à remplacer au fur et à mesure que les pages existent)
$destinations = [
    'patient'        => 'dashboard/dashboard.php',
    'employe'        => '#dashboard_employe.php',
    'medecin'        => 'dashboard_Medecin.php',
    'administrateur' => '#dashboard_admin.php',
];

// Déjà connecté : on renvoie vers sa page
if (isset($_SESSION['role'], $_SESSION['role'])) {
    header('Location: ' . $destinations[$_SESSION['role']]);
    exit;
}

$erreur = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mdp   = $_POST['mot_de_passe'] ?? '';

    // On cherche l'utilisateur et, en même temps, son rôle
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
        // Le rôle vient de la base de données, jamais du formulaire
        if ($u['est_admin'])                 { $role = 'administrateur'; }
        elseif ($u['est_medecin'])           { $role = 'medecin'; }
        elseif ($u['poste_employe'] !== null){ $role = 'employe'; }
        elseif ($u['est_patient'])           { $role = 'patient'; }
        else                                 { $role = ''; }

        if ($role === '') {
            $erreur = "Email ou mot de passe incorrect";
        } else {
            session_regenerate_id(true);
            $_SESSION['id']    = (int) $u['id'];
            $_SESSION['nom']   = $u['nom'];
            $_SESSION['role']  = $u['role'];
            $_SESSION['poste'] = $u['poste_employe'];   // ex. « secrétaire »

            // Compte créé par l'administrateur : mot de passe provisoire à changer
            if ($u['doit_changer_mdp']) {
                header('Location: changer_mdp.php');
                exit;
            }
            header('Location: ' . $destinations[$role]);
            exit;
        }
    }
    $_SESSION['id'] = $user['id'];
$_SESSION['role'] = $user['role']; // il vient de la table utilisateur

$role = strtolower(trim($user['role'] ?? ''));
$_SESSION['role'] = $role;

if ($user['role'] == 'medecin') {
    header("Location: dashboard_Medecin.php");
    exit;
}
if ($user['role'] == 'patient') {
    header("Location: dashboard_patient.php");
    exit;
}
if ($user['role'] == 'employe') {
    header("Location: dashboard_employe.php");
    exit;
}
echo"role trouve dans la base : [" .$user['role'] . "]";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="commun.css">
    <link rel="stylesheet" href="connexion.css">
</head>

<body>
<?php require 'menu.php' ?>

    <div class="card">
        <h1>
            Connexion au portail
        </h1>
        <p class="sub">Sélectionner votre role</p>
        <div class="roles">
            <a href="?role=patient" class="active">Patient</a>
            <a href="?role=employe" class="active">Employé</a>
            <a href="?role=medecin" class="active">Médecin</a>
            <a href="?role=admin" class="active">Administrateur</a>
        </div>
        <h2 style="text-align: center;color: #1e3a8a;text-transform: capitalize;">Connexion</h2>
        <?php if ($erreur !==''): ?>
            <p style="color:#b00020; text-aligne:center; "><?=e($erreur)?></p>
        <?php endif;?>
        <form method="POST" action="connexion.php">
            <label for="email">Email ou Identifiant</label>
            <input type="text" name="email" placeholder="ex: nom@cabinet.cm" value="<?=e($email)?>" required>
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password"  name="mot_de_passe" required>

            <div class="option">
                <label style="display: flex;align-items:center;gap: 5px;margin: 0;font-weight: normal;">
                    <input type="checkbox" name="remember" style="width: auto;">Se souvenir de moi
                </label>
                <a href="#mot-de-passe-oublie">Mot de passe oublié</a>
            </div>

            <button type="submit">Se connecter &gt;</button>
        </form>
    </div>
</body>

</html>