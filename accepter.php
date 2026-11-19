<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=moncoeurapp;charset=utf8", "root", "");
$id = $_GET['id'];

// On change juste le statut
$pdo->prepare("UPDATE rendez_vous SET statut = 'accepte' WHERE id = ?")->execute([$id]);

// On retourne sur le dashboard
header("Location: dashboard_Medecin.php");
exit();
?>