<?php
session_start();
require '../db.php';
if (!isset($_SESSION['id'], $_SESSION['role'])) {
    header('location: ../connexion.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../commun.css">
    <link rel="stylesheet" href="./dashboard.css">
</head>

<body>
    
    <div id="page">
        <?php
        require '../menu.php';
        ?>
        <main class="baniere">
            <div class="contenu">
                <h1>
                    Bienvenue, <?= e($_SESSION['nom'] ?? 'utilisateur') ?>!
                </h1>
                <div class="role">
                    <div class="logo"></div> Role : <b><?= e($_SESSION['role']) ?></b>
                </div>
            </div>
        </main>
        <!-- MON PROFIL -->
        <section class="profil">
            <h2>Mon profil</h2>
            <div class="profil-contenu">
                <div class="avatar">
                    <?= e(strtoupper(substr($_SESSION['nom'] ?? 'U', 0, 1))) ?>
                </div>
                <div>
                    <h3><?= e($_SESSION['nom'] ?? 'Utilisateur') ?></h3>
                    <p>
                        Espace : <?= e($_SESSION['role']) ?>
                    </p>
                    <p>Statut : Connecté</p>
                </div>
            </div>
        </section>
        <!-- MES SERVICES -->
        <section class="statistiques">
            <article class="carte">
                <div class="icone">■</div>
                <h3>Mes rendez-vous</h3>
                <p>Consultez vos rendez-vous médicaux.</p>
                <a href="#">Voir mes rendez-vous</a>
            </article>
            <article class="carte">
                <div class="icone">■</div>
                <h3>Mes consultations</h3>
                <p>Retrouvez vos consultations médicales.</p>
                <a href="#">Voir mes consultations</a>
            </article>
            <article class="carte">
                <div class="icone">■</div>
                <h3>Notifications</h3>
                <p>Restez informé des nouveautés.</p>
                <a href="#">Voir mes notifications</a>
            </article>
            <article class="carte">
                <div class="icone">■</div>
                <h3>Mon compte</h3>
                <p>Consultez vos informations personnelles.</p>
                <a href="#">Gérer mon compte</a>
            </article>
        </section>
        <!-- ACTIVITÉS RÉCENTES -->
        <section class="activites">
            <h2>Mes activités récentes</h2>
            <div class="activite-vide">
                <p>Aucune activité récente pour le moment.</p>
            </div>
        </section>
        <!-- CONSEIL SANTÉ -->
        <section class="conseil">
            <h2>Conseil santé ❤■</h2>
            <p>
                Prenez soin de votre santé.
                N'oubliez pas de programmer vos consultations
                médicales et de suivre les recommandations
                de votre médecin.
            </p>
        </section>
    </div>
</body>
<footer>
    <p>
        &copy; 2026 MonCœur - Cabinet médical.
        Tous droits réservés.
    </p>
</footer>

</html>