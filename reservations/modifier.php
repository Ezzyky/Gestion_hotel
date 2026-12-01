
<?php
include "../utils/admin_check.php";
include "../utils/auth.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
$stmt->execute([$id]);
$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    header("Location: index.php");
    exit;
}

$client_id = $reservation["client_id"];
$room_id = $reservation["room_id"];
$date_arrivee = $reservation["date_arrivee"];
$date_depart = $reservation["date_depart"];
$nombre_personnes = $reservation["nombre_personnes"];
$status = $reservation["status"];

$error = "";
$client_empty = "";
$client_invalid = "";
$room_empty = "";
$room_invalid = "";
$date_arrivee_empty = "";
$date_depart_empty = "";
$date_invalid = "";
$nombre_personnes_empty = "";
$nombre_personnes_invalid = "";
$capacite_exceeded = "";
$reservation_conflict = "";
$status_invalid = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $client_id = $_POST["client_id"] ?? "";
    $room_id = $_POST["room_id"] ?? "";
    $date_arrivee = $_POST["date_arrivee"] ?? "";
    $date_depart = $_POST["date_depart"] ?? "";
    $nombre_personnes = $_POST["nombre_personnes"] ?? "";
    $status = $_POST["status"] ?? "";

    $flag = 0;

    if (empty($client_id)) {
        $client_empty = "Veuillez sélectionner un client";
        $flag = 1;
    } elseif (filter_var($client_id, FILTER_VALIDATE_INT) === false || $client_id <= 0) {
        $client_invalid = "Client invalide";
        $flag = 1;
    }

    if (empty($room_id)) {
        $room_empty = "Veuillez sélectionner une chambre";
        $flag = 1;
    } elseif (filter_var($room_id, FILTER_VALIDATE_INT) === false || $room_id <= 0) {
        $room_invalid = "Chambre invalide";
        $flag = 1;
    }

    if (empty($date_arrivee)) {
        $date_arrivee_empty = "La date d'arrivée est obligatoire";
        $flag = 1;
    }

    if (empty($date_depart)) {
        $date_depart_empty = "La date de départ est obligatoire";
        $flag = 1;
    }

    $date1 = DateTime::createFromFormat("!Y-m-d", $date_arrivee);
    $date2 = DateTime::createFromFormat("!Y-m-d", $date_depart);

    if (!empty($date_arrivee) && !empty($date_depart)) {
        if (!$date1 || !$date2 || $date1->format("Y-m-d") !== $date_arrivee || $date2->format("Y-m-d") !== $date_depart) {
            $date_invalid = "Les dates sont invalides";
            $flag = 1;
        } elseif ($date2 <= $date1) {
            $date_invalid = "La date de départ doit être après la date d'arrivée";
            $flag = 1;
        }
    }

    if (empty($nombre_personnes)) {
        $nombre_personnes_empty = "Le nombre de personnes est obligatoire";
        $flag = 1;
    } elseif (filter_var($nombre_personnes, FILTER_VALIDATE_INT) === false || $nombre_personnes <= 0) {
        $nombre_personnes_invalid = "Nombre de personnes invalide";
        $flag = 1;
    }

    $statuts = ["en_attente", "confirmee", "annulee", "terminee"];

    if (!in_array($status, $statuts, true)) {
        $status_invalid = "Statut invalide";
        $flag = 1;
    }

    if ($flag === 0) {
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = ?");
        $stmt->execute([$client_id]);

        if (!$stmt->fetch()) {
            $client_invalid = "Ce client n'existe pas";
            $flag = 1;
        }

        $stmt = $pdo->prepare("SELECT * FROM chambres WHERE id = ?");
        $stmt->execute([$room_id]);
        $chambre = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$chambre) {
            $room_invalid = "Cette chambre n'existe pas";
            $flag = 1;
        } elseif ($chambre["status"] !== "disponible" && $room_id != $reservation["room_id"]) {
            $room_invalid = "Cette chambre n'est pas disponible";
            $flag = 1;
        }

        if ($flag === 0 && $nombre_personnes > $chambre["capacite"]) {
            $capacite_exceeded = "Le nombre de personnes dépasse la capacité de la chambre";
            $flag = 1;
        }

        if ($flag === 0 && $status !== "annulee") {
            $sql = "SELECT id FROM reservations WHERE room_id = ? AND id != ? AND status != 'annulee' AND date_arrivee < ? AND date_depart > ? LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$room_id, $id, $date_depart, $date_arrivee]);

            if ($stmt->fetch()) {
                $reservation_conflict = "Cette chambre est déjà réservée pour cette période";
                $flag = 1;
            }
        }

        if ($flag === 0) {
            $interval = $date1->diff($date2);
            $nombre_nuits = $interval->days;
            $prix_total = $nombre_nuits * $chambre["prix_par_nuit"];

            try {
                $stmt = $pdo->prepare("UPDATE reservations SET client_id = ?, room_id = ?, date_arrivee = ?, date_depart = ?, nombre_personnes = ?, prix_total = ?, status = ? WHERE id = ?");
                $stmt->execute([$client_id, $room_id, $date_arrivee, $date_depart, $nombre_personnes, $prix_total, $status, $id]);

                header("Location: index.php");
                exit;
            } catch (PDOException $e) {
                $error = "Une erreur est survenue lors de la modification";
            }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM chambres WHERE status = 'disponible' OR id = ? ORDER BY numero_chambre");
$stmt->execute([$reservation["room_id"]]);
$chambres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier réservation</title>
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
<h2>Modifier une réservation</h2>

<p style="color:red;"><?= htmlspecialchars($error) ?></p>

<form method="POST">

    <label for="client_id">Client</label><br>
    <select name="client_id" id="client_id">
        <option value="">-- Sélectionnez un client --</option>
        <?php foreach ($clients as $client): ?>
            <option value="<?= $client["id"] ?>" <?= $client_id == $client["id"] ? "selected" : "" ?>>
                <?= htmlspecialchars($client["nom"] . " " . $client["prenom"]) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span style="color:red;"><?= htmlspecialchars($client_empty . $client_invalid) ?></span>
    <br><br>

    <label for="room_id">Chambre</label><br>
    <select name="room_id" id="room_id">
        <option value="">-- Sélectionnez une chambre --</option>
        <?php foreach ($chambres as $chambre): ?>
            <option value="<?= $chambre["id"] ?>" <?= $room_id == $chambre["id"] ? "selected" : "" ?>>
                Chambre <?= $chambre["numero_chambre"] ?> - <?= htmlspecialchars($chambre["type"]) ?> - <?= $chambre["prix_par_nuit"] ?> DH
            </option>
        <?php endforeach; ?>
    </select>
    <span style="color:red;"><?= htmlspecialchars($room_empty . $room_invalid . $reservation_conflict . $capacite_exceeded) ?></span>
    <br><br>

    <label for="date_arrivee">Date d'arrivée</label><br>
    <input type="date" name="date_arrivee" id="date_arrivee" value="<?= htmlspecialchars($date_arrivee) ?>">
    <span style="color:red;"><?= htmlspecialchars($date_arrivee_empty) ?></span>
    <br><br>

    <label for="date_depart">Date de départ</label><br>
    <input type="date" name="date_depart" id="date_depart" value="<?= htmlspecialchars($date_depart) ?>">
    <span style="color:red;"><?= htmlspecialchars($date_depart_empty . $date_invalid) ?></span>
    <br><br>

    <label for="nombre_personnes">Nombre de personnes</label><br>
    <input type="number" name="nombre_personnes" id="nombre_personnes" min="1" value="<?= htmlspecialchars((string)$nombre_personnes) ?>">
    <span style="color:red;"><?= htmlspecialchars($nombre_personnes_empty . $nombre_personnes_invalid) ?></span>
    <br><br>

    <label for="status">Statut</label><br>
    <select name="status" id="status">
        <option value="en_attente" <?= $status === "en_attente" ? "selected" : "" ?>>En attente</option>
        <option value="confirmee" <?= $status === "confirmee" ? "selected" : "" ?>>Confirmée</option>
        <option value="annulee" <?= $status === "annulee" ? "selected" : "" ?>>Annulée</option>
        <option value="terminee" <?= $status === "terminee" ? "selected" : "" ?>>Terminée</option>
    </select>
    <span style="color:red;"><?= htmlspecialchars($status_invalid) ?></span>
    <br><br>

    <button type="submit">Modifier</button>
    <a href="index.php">Annuler</a>

</form>

</body>
</html>
