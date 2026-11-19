<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MEDECIN PRO</title>
    <link rel="stylesheet" href="commun.css">
    <link rel="stylesheet" href="Acceuil.css">
</head>

<body>

    <div id="page">
        <?php
        require 'menu.php';
        ?>
        <main>
            <div class="photo"><img src="1789028103727.png" alt="photo du medecin"></div>
            <div class="cadre"><span class="logo">?</span> <span class="bandeau"><b>Cabinet médical . Soins
                        accessibles</b></span>
                <div class="bord-orange">
                    <div class="bord-bleu">
                        <h2 class="titre">Cabinet médical :<br>Prenez rendez-vous en ligne</h2>
                        <p>Créez votre compte, choisissez<br>une date et le médecin vous répond.</p> <a
                            href="compte.php" class="compte">Créer un compte</a><span class="plus">+</span>
                    </div>
                </div>
            </div>
            <div class="cadre2">
                <p><b>Un rendez-vous en quelques clics sans attente au téléphone</b> </p><a href="####"
                    class="infos"><b>Voir les infos</b></a>
            </div>
            <div class="cadre3"><span class="logo2"><b>comment ca marche</b></span>
                <div class="etape1"><span class="num1">1</span>
                    <p class="p">Créez votre compte</p>
                </div>
                <div class="etape2"><span class="num2">2</span>
                    <p class="p">Demandez un rendez-vous</p>
                </div>
                <div class="etape3"><span class="num3">3</span>
                    <p class="p">Le médecin vous répond</p>
                </div>
            </div>
        </main>

    </div>
    <footer><svg class="vague" viewBox="0 0 380 20" preserveAspectRatio="none">
            <path d="M0  12 Q 25 0 50 12 T 100 12 T 150 12 T 200 12 T 250 12 T 300 12 T 350 12 T 400 12 V20 H0 Z"
                fill="orange"></path>
        </svg>
        <div class="cartes">
            <div class="carte"><b>3</b><br>étapes</div>
            <div class="carte"><b>24h</b><br>réponses</div>
            <div class="liens">WhatsApp<br>Twitter</div>
        </div>
    </footer>
</body>

</html>