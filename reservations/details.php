
<?php
include "../utils/admin_check.php";
include "../utils/auth.php";

if (isset($_GET["id"]) && !empty($_GET["id"])) {
    $id = (int) $_GET["id"];

    $stmt = $pdo->prepare("
        SELECT reservations.*, clients.nom, clients.prenom, chambres.numero_chambre, chambres.type, chambres.prix_par_nuit
        FROM reservations
        INNER JOIN clients ON reservations.client_id = clients.id
        INNER JOIN chambres ON reservations.room_id = chambres.id
        WHERE reservations.id = ?
    ");
    $stmt->execute([$id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reservation) {
        header("Location: index.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails de la réservation</title>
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

<h1>Détails de la réservation <?= htmlspecialchars($reservation["id"]) ?></h1>

<ul>
    <li><strong>Client :</strong> <?= htmlspecialchars($reservation["nom"] . " " . $reservation["prenom"]) ?></li>
    <li><strong>Chambre :</strong> <?= htmlspecialchars($reservation["numero_chambre"]) ?></li>
    <li><strong>Type de chambre :</strong> <?= htmlspecialchars($reservation["type"]) ?></li>
    <li><strong>Prix par nuit :</strong> <?= htmlspecialchars($reservation["prix_par_nuit"]) ?> DH</li>
    <li><strong>Date d'arrivée :</strong> <?= htmlspecialchars($reservation["date_arrivee"]) ?></li>
    <li><strong>Date de départ :</strong> <?= htmlspecialchars($reservation["date_depart"]) ?></li>
    <li><strong>Nombre de personnes :</strong> <?= htmlspecialchars($reservation["nombre_personnes"]) ?></li>
    <li><strong>Prix total :</strong> <?= htmlspecialchars($reservation["prix_total"]) ?> DH</li>
    <li><strong>Statut :</strong> <?= htmlspecialchars($reservation["status"]) ?></li>
    <li><strong>Créée le :</strong> <?= htmlspecialchars($reservation["created_at"]) ?></li>
</ul>

<form action="index.php" method="GET">
    <button type="submit">Retour à la liste</button>
</form>

</body>
</html>
