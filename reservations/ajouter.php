
<?php
include "../utils/admin_check.php";
include "../utils/auth.php";

$error = "";
$client_empty = "";
$client_invalid = "";
$room_empty = "";
$room_invalid = "";
$date_arrivee_empty = "";
$date_depart_empty = "";
$date_invalid = "";
$date_arrivee_past = "";
$nombre_personnes_empty = "";
$nombre_personnes_invalid = "";
$reservation_conflict = "";
$capacite_exceeded = "";
$status_empty = "";
$status_invalid = "";

$client_id = "";
$room_id = "";
$date_arrivee = "";
$date_depart = "";
$nombre_personnes = "";
$status = "en_attente";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $flag = 0;

    if (isset($_POST["ajouter"])) {
        $client_id = trim($_POST["client_id"] ?? "");
        $room_id = trim($_POST["room_id"] ?? "");
        $date_arrivee = trim($_POST["date_arrivee"] ?? "");
        $date_depart = trim($_POST["date_depart"] ?? "");
        $nombre_personnes = trim($_POST["nombre_personnes"] ?? "");
        $status = trim($_POST["status"] ?? "");

        if (empty($client_id)) {
            $client_empty = "Veuillez sélectionner un client.";
            $flag++;
        } elseif (filter_var($client_id, FILTER_VALIDATE_INT) === false || $client_id <= 0) {
            $client_invalid = "Le client sélectionné est invalide.";
            $flag++;
        }

        if (empty($room_id)) {
            $room_empty = "Veuillez sélectionner une chambre.";
            $flag++;
        } elseif (filter_var($room_id, FILTER_VALIDATE_INT) === false || $room_id <= 0) {
            $room_invalid = "La chambre sélectionnée est invalide.";
            $flag++;
        }

        if (empty($date_arrivee)) {
            $date_arrivee_empty = "Veuillez saisir la date d'arrivée.";
            $flag++;
        } else {
            $date1 = DateTime::createFromFormat('!Y-m-d', $date_arrivee);

            if (!$date1 || $date1->format('Y-m-d') !== $date_arrivee) {
                $date_invalid = "La date d'arrivée est invalide.";
                $flag++;
            } elseif ($date_arrivee < date("Y-m-d")) {
                $date_arrivee_past = "La date d'arrivée ne peut pas être dans le passé.";
                $flag++;
            }
        }

        if (empty($date_depart)) {
            $date_depart_empty = "Veuillez saisir la date de départ.";
            $flag++;
        } else {
            $date2 = DateTime::createFromFormat('!Y-m-d', $date_depart);

            if (!$date2 || $date2->format('Y-m-d') !== $date_depart) {
                $date_invalid = "La date de départ est invalide.";
                $flag++;
            }
        }

        if (!empty($date_arrivee) && !empty($date_depart) && isset($date1, $date2) && $date1 && $date2 && $date1->format('Y-m-d') === $date_arrivee && $date2->format('Y-m-d') === $date_depart && $date_depart <= $date_arrivee) {
            $date_invalid = "La date de départ doit être postérieure à la date d'arrivée.";
            $flag++;
        }

        if (empty($nombre_personnes)) {
            $nombre_personnes_empty = "Veuillez saisir le nombre de personnes.";
            $flag++;
        } elseif (filter_var($nombre_personnes, FILTER_VALIDATE_INT) === false || $nombre_personnes <= 0) {
            $nombre_personnes_invalid = "Le nombre de personnes doit être un entier positif.";
            $flag++;
        }

        $status_valides = ["en_attente", "confirmee", "annulee", "terminee"];

        if (empty($status)) {
            $status_empty = "Veuillez sélectionner un statut.";
            $flag++;
        } elseif (!in_array($status, $status_valides)) {
            $status_invalid = "Le statut sélectionné est invalide.";
            $flag++;
        }

        $client = false;
        $chambre = false;

        if ($flag === 0) {
            $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ?");
            $stmt->execute([$client_id]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$client) {
                $client_invalid = "Le client sélectionné n'existe pas.";
                $flag++;
            }

            $stmt = $pdo->prepare("SELECT * FROM chambres WHERE id = ?");
            $stmt->execute([$room_id]);
            $chambre = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$chambre) {
                $room_invalid = "La chambre sélectionnée n'existe pas.";
                $flag++;
            } elseif ($chambre['status'] !== "disponible") {
                $room_invalid = "Cette chambre n'est pas disponible.";
                $flag++;
            }
        }

        if ($flag === 0 && $chambre && $nombre_personnes > $chambre['capacite']) {
            $capacite_exceeded = "Le nombre de personnes dépasse la capacité maximale de la chambre.";
            $flag++;
        }

        if ($flag === 0) {
            $sql = "SELECT id FROM reservations WHERE room_id = ? AND status != 'annulee' AND date_arrivee < ? AND date_depart > ? LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$room_id, $date_depart, $date_arrivee]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($reservation) {
                $reservation_conflict = "Cette chambre est déjà réservée pendant cette période.";
                $flag++;
            }
        }

        if ($flag === 0) {
            $date1 = new DateTime($date_arrivee);
            $date2 = new DateTime($date_depart);
            $nombre_nuits = $date1->diff($date2)->days;
            $prix_total = $nombre_nuits * $chambre['prix_par_nuit'];

            try {
                $sql = "INSERT INTO reservations (client_id, room_id, date_arrivee, date_depart, nombre_personnes, prix_total, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$client_id, $room_id, $date_arrivee, $date_depart, $nombre_personnes, $prix_total, $status]);

                header("Location: index.php");
                exit();

            } catch (PDOException $e) {
                $error = "Impossible d'ajouter la réservation pour le moment. Veuillez réessayer.";
            }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT * FROM chambres ORDER BY id DESC");
$chambres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une réservation</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="page-reservations">
<nav class="sidebar">
    <a href="../dashboard.php" class="link-dashboard">Dashboard</a>
    <a href="../clients/index.php" class="link-clients">Clients</a>
    <ul>
        <li><a href="../clients/Ajouter.php">Ajouter un client</a></li>
    </ul>
    <a href="../chambres/index.php" class="link-chambres">Chambres</a>
    <ul>
        <li><a href="../chambres/ajouter.php">Ajouter une chambre</a></li>
    </ul>
    <a href="index.php">Réservations</a>
    <ul>
        <li><a href="ajouter.php">Ajouter une réservation</a></li>
    </ul>
        <a href="../auth/logout.php">Déconnexion</a>

</nav>

<form action="" method="POST">
    <h1>Ajouter une réservation</h1>

    <p style="color:red;"><?= htmlspecialchars($error) ?></p>

    <label for="client_id">Client</label><br>
    <select name="client_id" id="client_id">
        <option value="">-- Sélectionnez un client --</option>
        <?php foreach ($clients as $client): ?>
            <option value="<?= htmlspecialchars($client['id']) ?>" <?= $client_id == $client['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($client['nom'] . " " . $client['prenom']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span style="color:red;"><?= $client_empty ?> <?= $client_invalid ?></span>
    <br><br>

    <label for="room_id">Chambre</label><br>
    <select name="room_id" id="room_id">
        <option value="">-- Sélectionnez une chambre --</option>
        <?php foreach ($chambres as $chambre): ?>
            <?php if ($chambre['status'] === "disponible"): ?>
                <option value="<?= htmlspecialchars($chambre['id']) ?>" <?= $room_id == $chambre['id'] ? 'selected' : '' ?>>
                    Chambre <?= htmlspecialchars($chambre['numero_chambre']) ?> - <?= htmlspecialchars($chambre['type']) ?> - <?= htmlspecialchars($chambre['prix_par_nuit']) ?> MAD
                </option>
            <?php endif; ?>
        <?php endforeach; ?>
    </select>
    <span style="color:red;"><?= $room_empty ?> <?= $room_invalid ?></span>
    <br><br>

    <label for="date_arrivee">Date d'arrivée</label><br>
    <input type="date" id="date_arrivee" name="date_arrivee" value="<?= htmlspecialchars($date_arrivee) ?>">
    <span style="color:red;"><?= $date_arrivee_empty ?> <?= $date_arrivee_past ?> <?= $date_invalid ?></span>
    <br><br>

    <label for="date_depart">Date de départ</label><br>
    <input type="date" id="date_depart" name="date_depart" value="<?= htmlspecialchars($date_depart) ?>">
    <span style="color:red;"><?= $date_depart_empty ?> <?= $date_invalid ?></span>
    <br><br>

    <label for="nombre_personnes">Nombre de personnes</label><br>
    <input type="number" id="nombre_personnes" name="nombre_personnes" min="1" value="<?= htmlspecialchars($nombre_personnes) ?>">
    <span style="color:red;"><?= $nombre_personnes_empty ?> <?= $nombre_personnes_invalid ?> <?= $capacite_exceeded ?></span>
    <br><br>

    <label for="status">Statut de la réservation</label><br>
    <select name="status" id="status">
        <option value="">Sélectionnez un statut</option>
        <option value="en_attente" <?= $status === "en_attente" ? 'selected' : '' ?>>En attente</option>
        <option value="confirmee" <?= $status === "confirmee" ? 'selected' : '' ?>>Confirmée</option>
        <option value="annulee" <?= $status === "annulee" ? 'selected' : '' ?>>Annulée</option>
        <option value="terminee" <?= $status === "terminee" ? 'selected' : '' ?>>Terminée</option>
    </select>
    <span style="color:red;"><?= $status_empty ?> <?= $status_invalid ?></span>
    <br><br>

    <button type="submit" name="ajouter">Ajouter</button>
</form>

<form action="index.php">
    <button type="submit">Retour à la liste</button>
</form>

</body>
</html>
