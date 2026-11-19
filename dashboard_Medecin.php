<?php
// ==========================================
// FICHIER : dashboard_medecin.php
// ROLE : Espace médecin - Demandes de rendez-vous
// PROJET : Site du cabinet médical - v1.2
// ==========================================

session_start();

// 1. SECURITE : Seul un médecin peut voir cette page
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'medecin') {
    header("Location: connexion.php");
    exit();
}

// 2. CONNEXION A LA BASE DE DONNEES
// Change le nom de la base si la tienne est différente
try {
    $pdo = new PDO("mysql:host=localhost;dbname=moncoeurapp;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erreur de connexion à la base : " . $e->getMessage());
}

$id_medecin = $_SESSION['id'];

// 3. ON RECUPERE LES DEMANDES EN ATTENTE POUR CE MEDECIN
// On joint rendez_vous + utilisateur pour avoir le nom du patient
$sql_attente = "
    SELECT rendez_vous.id, rendez_vous.date, rendez_vous.heure, rendez_vous.motif_consultation, rendez_vous.date_creation, u.nom 
    FROM rendez_vous 
    JOIN utilisateur u ON rendez_vous.id_patient = u.id
    WHERE rendez_vous.id_medecin = ? AND rendez_vous.statut = 'en attente'
    ORDER BY rendez_vous.date ASC, rendez_vous.heure ASC
";
$stmt = $pdo->prepare($sql_attente);
$stmt->execute([$id_medecin]);
$demandes_attente = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. ON RECUPERE LES RENDEZ-VOUS ACCEPTES
$sql_acceptes = "
    SELECT r.date, r.heure, r.motif_consultation, u.nom 
    FROM rendez_vous r
    JOIN utilisateur u ON r.id_patient = u.id
    WHERE r.id_medecin = ? AND r.statut = 'accepte'
    ORDER BY r.date ASC, r.heure ASC
";
$stmt2 = $pdo->prepare($sql_acceptes);
$stmt2->execute([$id_medecin]);
$rendez_vous_acceptes = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Espace médecin - Demandes</title>
<link rel="stylesheet" href="dashboard_medecin.css">
</head>
<body>

<header>
    <div class="act"><div class="actif">
            +
        </div> <b>Cabinet médical</b></div>
    <div>
        <a href="#">Accueil</a>
        <a href="dashboard_Medecin.php">Demandes</a>
        <a href="#">Patients</a>
        <a href="#">Statistiques</a>
        <a href="deconnexion.php">Se déconnecter</a>
    </div>
</header>

<h2 style="padding: 0 20px;">Demandes de rendez-vous</h2>
<p style="padding: 0 20px;">Acceptez ou refusez les demandes. Sans réponse sous 24 heures, une demande expire automatiquement.</p>

<div class="container">

    <!-- COLONNE GAUCHE : DEMANDES A TRAITER -->
    <div class="gauche">
        <div class="filtres">
            <button class="actif">En attente (<?php echo count($demandes_attente); ?>)</button>
            <button>Acceptées</button>
            <button>Refusées</button>
            <button>Expirées</button>
        </div>

        <h3>À traiter</h3>

        <?php if (empty($demandes_attente)): ?>
            <p>Aucune demande en attente pour le moment.</p>
        <?php endif; ?>

        <?php foreach ($demandes_attente as $demande): ?>
            <div class="carte">
                <span class="expire">En attente</span>
                <b><?php echo htmlspecialchars($demande['nom']); ?></b><br>
                <?php echo $demande['date']; ?> - <?php echo $demande['heure']; ?><br>
                Motif : <?php echo htmlspecialchars($demande['motif_consultation']); ?><br><br>

                <!-- Boutons qui envoient l'id de la demande -->
                <a href="accepter.php?id=<?php echo $demande['id']; ?>">
                    <button class="btn-accepter">Accepter</button>
                </a>
                <a href="refuser.php?id=<?php echo $demande['id']; ?>">
                    <button class="btn-refuser">Refuser</button>
                </a>
            </div>
        <?php endforeach; ?>

    </div>

    <!-- COLONNE DROITE : RENDEZ-VOUS ACCEPTES -->
    <div class="droite">
        <h3>Rendez-vous acceptés</h3>

        <?php if (empty($rendez_vous_acceptes)): ?>
            <p>Aucun rendez-vous accepté.</p>
        <?php endif; ?>

        <?php foreach ($rendez_vous_acceptes as $rdv): ?>
            <div class="accepte-box">
                <b><?php echo $rdv['date']; ?> - <?php echo $rdv['heure']; ?></b><br>
                <?php echo htmlspecialchars($rdv['nom']); ?> - <?php echo htmlspecialchars($rdv['motif_consultation']); ?>
            </div>
        <?php endforeach; ?>

        <p style="font-size:12px; color:grey;">Cliquez sur accepter ou refuser pour mettre à jour la liste.</p>
    </div>

</div>
</body>
</html>