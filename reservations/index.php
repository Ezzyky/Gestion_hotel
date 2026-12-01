
<?php
include "../utils/admin_check.php";
include "../utils/auth.php";

$limit = 10;
$page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $limit;

$stmt = $pdo->query("SELECT COUNT(*) FROM reservations");
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

$stmt = $pdo->prepare("
    SELECT reservations.*, clients.nom, clients.prenom, chambres.numero_chambre
    FROM reservations
    INNER JOIN clients ON reservations.client_id = clients.id
    INNER JOIN chambres ON reservations.room_id = chambres.id
    ORDER BY reservations.id DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$firstRecord = $totalRecords > 0 ? $offset + 1 : 0;
$lastRecord = min($offset + $limit, $totalRecords);

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if (isset($_GET["details"])) {
        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null && $id > 0) {
            header("Location: details.php?id=" . $id);
            exit;
        }
    }

    if (isset($_GET["modifier"])) {
        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null && $id > 0) {
            header("Location: modifier.php?id=" . $id);
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservations</title>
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

<form action="ajouter.php" method="GET">
    <button type="submit">Ajouter une réservation</button>
</form>

<p>
    Affichage de <?= $firstRecord ?> à <?= $lastRecord ?>
    sur <?= $totalRecords ?> réservations
</p>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Client</th>
            <th>Chambre</th>
            <th>Date d'arrivée</th>
            <th>Date de départ</th>
            <th>Personnes</th>
            <th>Prix total</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
    <?php if (!empty($reservations)): ?>
        <?php foreach ($reservations as $reservation): ?>
            <tr>
                <td><?= htmlspecialchars($reservation["id"]) ?></td>
                <td><?= htmlspecialchars($reservation["nom"] . " " . $reservation["prenom"]) ?></td>
                <td><?= htmlspecialchars($reservation["numero_chambre"]) ?></td>
                <td><?= htmlspecialchars($reservation["date_arrivee"]) ?></td>
                <td><?= htmlspecialchars($reservation["date_depart"]) ?></td>
                <td><?= htmlspecialchars($reservation["nombre_personnes"]) ?></td>
                <td><?= htmlspecialchars($reservation["prix_total"]) ?> DH</td>
                <td><?= htmlspecialchars($reservation["status"]) ?></td>
                <td>
                    <form action="index.php" method="GET">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($reservation["id"]) ?>">
                        <button name="details" type="submit">Voir détails</button>
                    </form>

                    <form action="index.php" method="GET">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($reservation["id"]) ?>">
                        <button name="modifier" type="submit">Modifier</button>
                    </form>

                    <form action="delete.php" method="GET">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($reservation["id"]) ?>">
                    <button type="submit">Supprimer</button>
                </form>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="9">Aucune réservation enregistrée pour le moment.</td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

<div style="margin-top: 20px;">
    <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>">Previous</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <?php if ($i == $page): ?>
            <strong><?= $i ?></strong>
        <?php else: ?>
            <a href="?page=<?= $i ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page + 1 ?>">Next</a>
    <?php endif; ?>
</div>

</body>
</html>
