<?php
session_start();
require 'db.php';

// Page réservée aux patients connectés
if (!isset($_SESSION['id'], $_SESSION['role'])) {
    header('Location: connexion.php');
    exit;
}
if ($_SESSION['role'] !== 'patient') {
    header('Location: dashboard/dashboard.php');
    exit;
}

$idPatient = (int) $_SESSION['id'];

// Les demandes en attente depuis plus de 24 h passent à « expiré »
expirer_demandes($pdo);

// Jeton de sécurité des formulaires
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Heures proposées : 05:00 à 23:30, toutes les 30 minutes
$heures = [];
for ($h = 5; $h <= 23; $h++) {
    $heures[] = sprintf('%02d:00', $h);
    $heures[] = sprintf('%02d:30', $h);
}

function date_fr(string $date): string {
    $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $mois  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.',
              'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return $jours[(int) date('w', $t)] . ' ' . date('j', $t) . ' '
         . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

// Médecins disponibles
$medecins = $pdo->query(
    "SELECT m.id, u.nom, m.specialite
     FROM medecin m JOIN utilisateur u ON u.id = m.id
     ORDER BY u.nom"
)->fetchAll();

$erreurs = [];
$vals = ['medecin' => '', 'date' => '', 'heure' => '', 'motif_consultation' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die("Requête invalide.");
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'annuler') {
        // Le patient annule sa propre demande, tant qu'elle est en attente
        $st = $pdo->prepare(
            "UPDATE rendez_vous SET statut = 'annulé'
             WHERE id = ? AND id_patient = ? AND statut = 'en attente'"
        );
        $st->execute([(int) ($_POST['id'] ?? 0), $idPatient]);
        $_SESSION['flash'] = ['ok', "Votre demande a été annulée."];
        header('Location: rendez_vous.php');
        exit;
    }

    if ($action === 'demander') {
        $vals['medecin'] = (string) ($_POST['medecin'] ?? '');
        $vals['date']    = trim($_POST['date'] ?? '');
        $vals['heure']   = trim($_POST['heure'] ?? '');
        $vals['motif_consultation']   = trim($_POST['motif_consultation'] ?? '');

        // Médecin existant ?
        $idMedecin = (int) $vals['medecin'];
        $st = $pdo->prepare("SELECT id FROM medecin WHERE id = ?");
        $st->execute([$idMedecin]);
        if (!$st->fetch()) {
            $erreurs[] = "Choisissez un médecin.";
        }

        // Date valide et dans le futur ?
        $d = DateTime::createFromFormat('Y-m-d', $vals['date']);
        if (!$d || $d->format('Y-m-d') !== $vals['date']) {
            $erreurs[] = "La date n'est pas valide.";
        } elseif (!in_array($vals['heure'], $heures, true)) {
            $erreurs[] = "Choisissez une heure dans la liste.";
        } elseif (strtotime($vals['date'] . ' ' . $vals['heure']) <= time()) {
            $erreurs[] = "Choisissez une date et une heure à venir.";
        }

        if ($vals['motif'] === '') {
            $erreurs[] = "Indiquez le motif de la consultation.";
        } elseif (mb_strlen($vals['motif_consultation']) > 255) {
            $erreurs[] = "Le motif est trop long (255 caractères maximum).";
        }

        // Créneau déjà pris pour ce médecin ?
        if (!$erreurs) {
            $st = $pdo->prepare(
                "SELECT id FROM rendez_vous
                 WHERE id_medecin = ? AND `date` = ? AND heure = ?
                   AND statut IN ('en attente', 'accepté')"
            );
            $st->execute([$idMedecin, $vals['date'], $vals['heure'] . ':00']);
            if ($st->fetch()) {
                $erreurs[] = "Ce créneau n'est plus disponible. Choisissez une autre heure.";
            }
        }

        if (!$erreurs) {
            $st = $pdo->prepare(
                "INSERT INTO rendez_vous
                    (`date`, heure, motif_consultation, statut, id_patient, id_medecin)
                 VALUES (?, ?, ?, 'en attente', ?, ?)"
            );
            $st->execute([
                $vals['date'], $vals['heure'] . ':00', $vals['motif'],
                $idPatient, $idMedecin
            ]);
            $_SESSION['flash'] = ['ok', "Votre demande a été envoyée. Le médecin vous répondra sous 24 heures."];
            header('Location: rendez_vous.php');
            exit;
        }
    }
}

// Mes demandes
$st = $pdo->prepare(
    "SELECT r.id, r.`date`, r.heure, r.motif_consultation, r.statut, u.nom AS medecin
     FROM rendez_vous r JOIN utilisateur u ON u.id = r.id_medecin
     WHERE r.id_patient = ?
     ORDER BY r.`date` DESC, r.heure DESC"
);
$st->execute([$idPatient]);
$demandes = $st->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Étiquettes de statut : texte + classe de couleur
$badges = [
    'en attente' => ['En attente', 'b-attente'],
    'accepté'    => ['Accepté',    'b-accepte'],
    'refusé'     => ['Refusé',     'b-refuse'],
    'annulé'     => ['Annulé',     'b-autre'],
    'expiré'     => ['Expiré',     'b-autre'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes rendez-vous - Cabinet Médical</title>
    <link rel="stylesheet" href="commun.css">
    <link rel="stylesheet" href="rendez_vous.css">
</head>
<body>
<div id="page">
    <?php require 'menu.php'; ?>

    <div class="rdv">
        <h1>Demander un rendez-vous</h1>
        <p>Choisissez une date et une heure. Le médecin répond à votre demande sous 24 heures.</p>
        <div class="urgence">En cas d’urgence, appelez directement le cabinet.</div>

        <?php if ($flash): ?>
            <div class="msg-ok"><?= e($flash[1]) ?></div>
        <?php endif; ?>
        <?php if ($erreurs): ?>
            <div class="msg-err">
                <?php foreach ($erreurs as $msg): ?>
                    <p><?= e($msg) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="cols">
            <section class="carte">
                <h2>Nouvelle demande</h2>
                <?php if (!$medecins): ?>
                    <p>Aucun médecin n'est disponible pour le moment.</p>
                <?php else: ?>
                <form method="post" action="rendez_vous.php">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="demander">

                    <label for="medecin">Médecin</label>
                    <select id="medecin" name="medecin" required>
                        <?php foreach ($medecins as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"
                                <?= ((string) $m['id'] === $vals['medecin']) ? 'selected' : '' ?>>
                                <?= e($m['nom']) ?> · <?= e((string) $m['specialite']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>"
                           value="<?= e($vals['date']) ?>" required>

                    <label for="heure">Heure</label>
                    <select id="heure" name="heure" required>
                        <?php foreach ($heures as $h): ?>
                            <option value="<?= $h ?>" <?= ($h === $vals['heure']) ? 'selected' : '' ?>><?= $h ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="motif">Motif de la consultation</label>
                    <textarea id="motif" name="motif" rows="4" maxlength="255" required><?= e($vals['motif_consultation']) ?></textarea>

                    <button type="submit" class="btn-envoyer">Demander un rendez-vous</button>
                </form>
                <?php endif; ?>
            </section>

            <section class="carte">
                <h2>Mes demandes</h2>
                <?php if (!$demandes): ?>
                    <p>Vous n'avez pas encore fait de demande.</p>
                <?php endif; ?>
                <?php foreach ($demandes as $r): ?>
                    <?php [$libelle, $classe] = $badges[$r['statut']] ?? [$r['statut'], 'b-autre']; ?>
                    <div class="ligne">
                        <div class="ligne-haut">
                            <strong><?= e(date_fr($r['date'])) ?> · <?= e(substr($r['heure'], 0, 5)) ?></strong>
                            <span class="badge <?= $classe ?>"><?= e($libelle) ?></span>
                        </div>
                        <p><?= e($r['medecin']) ?> · <?= e((string) $r['motif_consultation']) ?></p>
                        <?php if ($r['statut'] === 'expiré'): ?>
                            <p>Sans réponse sous 24 h. Vous pouvez refaire une demande.</p>
                        <?php endif; ?>
                        <?php if ($r['statut'] === 'en attente'): ?>
                            <form method="post" action="rendez_vous.php" style="margin-top:12px">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="annuler">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="btn-annuler">Annuler la demande</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
    </div>
</div>
</body>
</html>
