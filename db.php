<?php
// db.php : connexion à MySQL, à inclure dans chaque page avec require 'db.php';
$hote = 'localhost';
$base = 'moncoeurapp';
$user = 'root';   // utilisateur par défaut de WampServer
$pass = '';       // mot de passe vide par défaut

try {
 /* permet de parler a la base de donne */   $pdo = new PDO(
        "mysql:host=$hote;dbname=$base;charset=utf8mb4",/* ouvre la connexion a MYSQL */
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,/* si la requete echoue php envoi le message d'erreur */
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,/* le resultat arrive sous la forme $ligne['email'] plutot qu'avec des numeros */
        ]
    );
} catch (PDOException $e) {/* si la connexion echoue, la page arrive avec un message d'erreur simple */
    die("Erreur de connexion à la base de données.");
}

// Affichage sûr d'un texte dans une page HTML
function e($str){
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Passe en « expiré » les demandes en attente depuis plus de 24 h
function expirer_demandes(PDO $pdo): void {
    $pdo->exec("UPDATE rendez_vous
                SET statut = 'expiré'
                WHERE statut = 'en attente'
                  AND date_creation < NOW() - INTERVAL 24 HOUR");
}