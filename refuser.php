<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=moncoeurapp;charset=utf8", "root", "");
$id = $_GET['id'];

$pdo->prepare("UPDATE rendez_vous SET statut = 'refuse' WHERE id = ?")->execute([$id]);

header("Location: dashboard_Medecin.php");
exit();
?>