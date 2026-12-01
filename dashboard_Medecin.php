<?php
session_start();
require 'db.php';

// Page réservée au médecin connecté
if (!isset($_SESSION['id'], $_SESSION['role'])) {
    header('Location: connexion.php');
    exit;
}
if ($_SESSION['role'] !== 'medecin') {
    header('Location: dashboard/dashboard.php');
    exit;
}

$idMedecin = (int) $_SESSION['id'];

expirer_demandes($pdo);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function date_fr(string $date): string {
    $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $mois  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.',
              'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return $jours[(int) date('w', $t)] . ' ' . date('j', $t) . ' '
         . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

// Accepter ou refuser une demande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die("Requête invalide.");
    }
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    if (in_array($action, ['accepter', 'refuser'], true) && $id > 0) {
        $nouveau = ($action === 'accepter') ? 'accepté' : 'refusé';
        try {
            $pdo->beginTransaction();

            // Seulement une demande en attente, adressée à CE médecin
            $st = $pdo->prepare(
                "UPDATE rendez_vous SET statut = ?
                 WHERE id = ? AND id_medecin = ? AND statut = 'en attente'"
            );
            $st->execute([$nouveau, $id, $idMedecin]);

            if ($st->rowCount() === 1) {
                // Trace dans le journal d'audit
                $pdo->prepare(
                    "INSERT INTO journal_audit (id_utilisateur, action, detail)
                     VALUES (?, ?, ?)"
                )->execute([
                    $idMedecin,
                    $action === 'accepter' ? 'acceptation_rendez_vous' : 'refus_rendez_vous',
                    'Rendez-vous n° ' . $id,
                ]);
                $_SESSION['flash'] = ($action === 'accepter')
                    ? "Le rendez-vous a été accepté."
                    : "Le rendez-vous a été refusé.";
            } else {
                $_SESSION['flash'] = "Cette demande n'est plus en attente.";
            }
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash'] = "Une erreur est survenue. Réessayez.";
        }
    }
    header('Location: dashboard_Medecin.php');
    exit;
}

// Onglets : clé dans l'adresse => statut en base
$onglets = [
    'attente' => ['en attente', 'En attente'],
    'accepte' => ['accepté',    'Acceptées'],
    'refuse'  => ['refusé',     'Refusées'],
    'expire'  => ['expiré',     'Expirées'],
];
$cle = $_GET['statut'] ?? 'attente';
if (!isset($onglets[$cle])) {
    $cle = 'attente';
}
$statutAffiche = $onglets[$cle][0];

// Nombre de demandes par statut
$st = $pdo->prepare(
    "SELECT statut, COUNT(*) AS n FROM rendez_vous
     WHERE id_medecin = ? GROUP BY statut"
);
$st->execute([$idMedecin]);
$compte = [];
foreach ($st->fetchAll() as $l) {
    $compte[$l['statut']] = (int) $l['n'];
}

// Demandes du statut affiché
$st = $pdo->prepare(
    "SELECT r.id, r.`date`, r.heure, r.motif_consultation, r.date_creation, u.nom AS patient
     FROM rendez_vous r JOIN utilisateur u ON u.id = r.id_patient
     WHERE r.id_medecin = ? AND r.statut = ?
     ORDER BY r.`date`, r.heure"
);
$st->execute([$idMedecin, $statutAffiche]);
$demandes = $st->fetchAll();

// Prochains rendez-vous acceptés
$st = $pdo->prepare(
    "SELECT r.`date`, r.heure, r.motif_consultation, u.nom AS patient
     FROM rendez_vous r JOIN utilisateur u ON u.id = r.id_patient
     WHERE r.id_medecin = ? AND r.statut = 'accepté' AND r.`date` >= CURDATE()
     ORDER BY r.`date`, r.heure LIMIT 5"
);
$st->execute([$idMedecin]);
$acceptes = $st->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demandes de rendez-vous - Cabinet Médical</title>
    <link rel="stylesheet" href="commun.css">
    <link rel="stylesheet" href="dashboard_medecin.css">
</head>
<body>
<div id="page">
    <?php require 'menu.php'; ?>
    <div class="med">
        <h1>Demandes de rendez-vous</h1>
        <p>Acceptez ou refusez les demandes. Sans réponse sous 24 heures, une demande expire automatiquement.</p>

        <?php if ($flash): ?>
            <div class="msg"><?= e($flash) ?></div>
        <?php endif; ?>

        <div class="onglets">
            <?php foreach ($onglets as $k => [$statut, $libelle]): ?>
                <a href="dashboard_Medecin.php?statut=<?= e($k) ?>"
                   class="<?= $k === $cle ? 'actif-onglet' : '' ?>">
                    <?= e($libelle) ?> (<?= $compte[$statut] ?? 0 ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <div class="cols">
            <section class="carte large">
                <h2><?= e($onglets[$cle][1]) ?></h2>

                <?php if (!$demandes): ?>
                    <p>Aucune demande dans cette liste.</p>
                <?php endif; ?>

                <?php foreach ($demandes as $r): ?>
                    <div class="ligne">
                        <div class="ligne-haut">
                            <strong style="font-size:18px"><?= e($r['patient']) ?></strong>
                            <?php if ($statutAffiche === 'en attente'):
                                $reste = strtotime($r['date_creation']) + 86400 - time();
                                $h = max(0, (int) ceil($reste / 3600)); ?>
                                <span class="badge">Expire dans <?= $h ?> h</span>
                            <?php endif; ?>
                        </div>
                        <p style="font-weight:bold;color:#1b1b2f">
                            <?= e(date_fr($r['date'])) ?> · <?= e(substr($r['heure'], 0, 5)) ?>
                        </p>
                        <p>Motif : <?= e((string) $r['motif_consultation']) ?></p>

                        <?php if ($statutAffiche === 'en attente'): ?>
                            <div class="actions">
                                <form method="post" action="dashboard_Medecin.php">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" name="action" value="accepter" class="btn-ok">Accepter</button>
                                </form>
                                <form method="post" action="dashboard_Medecin.php">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" name="action" value="refuser" class="btn-non">Refuser</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="carte etroite">
                <h2>Prochains rendez-vous</h2>
                <?php if (!$acceptes): ?>
                    <p>Aucun rendez-vous accepté à venir.</p>
                <?php endif; ?>
                <?php foreach ($acceptes as $a): ?>
                    <div class="ok">
                        <strong><?= e(date_fr($a['date'])) ?> · <?= e(substr($a['heure'], 0, 5)) ?></strong>
                        <p style="margin:4px 0 0;font-size:15px;color:#3b3b55">
                            <?= e($a['patient']) ?> · <?= e((string) $a['motif_consultation']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
                <p style="font-size:14px;color:#3b3b55">Chaque acceptation ou refus est enregistré dans le journal d’audit.</p>
            </section>
        </div>
    </div>
</div>
</body>
</html>