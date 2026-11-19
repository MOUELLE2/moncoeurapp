<?php
    require_once __DIR__ . "/db.php";
    $base = '/moncoeurapp/';
    $connecte = isset($_SESSION['role']);
?>
<nav>
    <h3>
        <div class="actif">
            +
        </div>
        Cabinet medical
    </h3>
    <a href="<?= $base ?>index.php" class="btn-accueil">Accueil</a>
    <a href="<?= $base ?>informations.php" class="btn-inscrire">Informations</a>

    <?php
        if ($connecte):
    ?>
        <a href="<?= $base ?>dashboard.php" class="btn-infos">Mon espace</a>
        <a href="<?= $base ?>deconnexion.php" class="btn-connecte">Se deconnecter</a>
        <span><?= e($_SESSION['nom'] ?? 'utilisateur') ?></span>
    <?php else: ?>
        <a href="<?= $base ?>connexion.php" class="btn-connecte">Se connecter</a>
        <span>Visiteur</span>
    <?php endif; ?>
</nav>