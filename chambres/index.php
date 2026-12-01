<?php
include "../utils/admin_check.php";
include "../utils/auth.php";

$stmt = $pdo->query("SELECT * FROM chambres ORDER BY id DESC");
$chambres = $stmt->fetchAll(PDO::FETCH_ASSOC);


$limit = 10;
$page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);
if (!$page || $page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $limit;
$stmt = $pdo->query("SELECT COUNT(*) FROM chambres");
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);
if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}
$stmt = $pdo->prepare("
    SELECT * FROM chambres
    ORDER BY id DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();
$chambre = $stmt->fetchAll(PDO::FETCH_ASSOC);
$firstRecord = $totalRecords > 0 ? $offset + 1 : 0;
$lastRecord = min($offset + $limit, $totalRecords);


if ($_SERVER["REQUEST_METHOD"] === "GET"){
    if (isset($_GET["details"])) {
        $id = $_GET['id'];
        if ($id !== false && $id !== null && $id > 0) {
            header("Location: details.php?id=" . $id);
            exit;
        }
    }

    if (isset($_GET["Modifier"])) {
        $id = $_GET['id'];
        if ($id !== false && $id !== null && $id > 0) {
            header("Location: modifier.php?id=" . $id);
            exit;
        }        
    }
    }

if ($_SERVER["REQUEST_METHOD"] === "POST"){
    if (isset($_POST["supprimer"])) {
        $id = $_POST['id'];
        if ($id !== false && $id !== null && $id > 0) {
            header("Location: delete.php?id=" . $id);
            exit;
        }
        header("Location: index.php");
        exit;

    }
}
 ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body class="page-chambres">
    <nav class="sidebar">
    <a href="../dashboard.php" class="link-dashboard">Dashboard</a>
    <a href="../clients/index.php" class="link-clients">Clients</a>
    <ul>
        <li><a href="../clients/Ajouter.php">Ajouter un client</a></li>
    </ul>
    <a href="index.php" class="link-chambres">Chambres</a>
    <ul>
        <li><a href="ajouter.php">Ajouter une chambre</a></li>
    </ul>
    <a href="../reservations/index.php">Reservations</a>
    <ul>
        <li><a href="../reservations/ajouter.php">Ajouter une réservation</a></li>
    </ul>
        <a href="../auth/logout.php">Déconnexion</a>

</nav>
    <form action="ajouter.php" method="GET">
            <button type="submit">Ajouter une chambre</button>
        </form>
        <p>
    Affichage de <?= $firstRecord ?> à <?= $lastRecord ?>
    sur <?= $totalRecords ?> clients
    </p>
    <table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Type</th>
            <th>Prix/nuit</th>
            <th>Capacité</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        <?php if (!empty($chambre)): ?>
        <tr>
            <td colspan="6">Aucun client enregistré pour le moment.</td>
        </tr>
         <?php foreach ($chambres as $chambre): ?>
        
        <tr>
            <td><?= htmlspecialchars($chambre['numero_chambre']) ?></td>
            <td><?= htmlspecialchars($chambre['type']) ?></td>
            <td><?= htmlspecialchars($chambre['prix_par_nuit']) ?></td>
            <td><?= htmlspecialchars($chambre['capacite']) ?></td>
            <td><?= htmlspecialchars($chambre['status']) ?></td>
            <td>
                
                <form action="index.php" method="GET">
                    <input type="hidden" name="id" value="<?=htmlspecialchars($chambre['id']);?>">
                    <button name="details" id="détails" type="submit">Voir détails</button>
                </form>
                <form action="index.php" method="GET">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($chambre['id']);?>">
                    <button name="Modifier" id="Modifier" type="submit">Modifier</button>
                </form>
                <form action="index.php" method="POST">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($chambre['id']);?>">
                    <button name="supprimer" id="supprimer" type="submit">Supprimer</button>
                </form>

            </td>
        </tr>
    <?php endforeach; ?>
       
<?php endif; ?>
    </tbody>
</table>
<div style="margin-top: 20px;">

    <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>">
            Previous
        </a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

        <?php if ($i == $page): ?>
            <strong><?= $i ?></strong>
        <?php else: ?>
            <a href="?page=<?= $i ?>">
                <?= $i ?>
            </a>
        <?php endif; ?>

    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page + 1 ?>">
            Next
        </a>
    <?php endif; ?>

</div>

</body>
</html>