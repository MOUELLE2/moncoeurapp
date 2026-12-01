<?php
require_once __DIR__ . '/db.php';
$base = '/moncoeurapp/';
$connecte = isset($_SESSION['role']);
$role = $connecte ? $_SESSION['role'] : '';
?>
<nav>
    <h3><div class="actif">+</div> Cabinet Médical</h3>

    <a href="<?= $base ?>index.php" class="btn-accueil">Accueil</a>
    <a href="<?= $base ?>informations.php" class="btn-inscrire">Informations</a>

    <?php if ($connecte): ?>
        <?php if ($role === 'medecin'): ?>
            <a href="<?= $base ?>dashboard_Medecin.php" class="btn-infos">Demandes</a>
        <?php elseif ($role === 'patient'): ?>
            <a href="<?= $base ?>dashboard/dashboard.php" class="btn-infos">Mon espace</a>
            <a href="<?= $base ?>rendez_vous.php" class="btn-infos">Mes rendez-vous</a>
        <?php else: ?>
            <a href="<?= $base ?>dashboard/dashboard.php" class="btn-infos">Mon espace</a>
        <?php endif; ?>
        <a href="<?= $base ?>deconnexion.php" class="btn-connecte">Se déconnecter</a>
        <span><?= e($_SESSION['nom']) ?></span>
    <?php else: ?>
        <a href="<?= $base ?>compte.php" class="btn-infos">S'inscrire</a>
        <a href="<?= $base ?>connexion.php" class="btn-connecte">Se connecter</a>
        <span>Visiteur</span>
    <?php endif; ?>
</nav>
