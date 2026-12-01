
<?php
include "../utils/admin_check.php";
include "../utils/auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete"])) {
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if ($id !== false && $id !== null && $id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            header("Location: index.php?error=delete");
            exit;
        }
    }

    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM reservations WHERE id = ?");
$stmt->execute([$id]);
$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de suppression</title>
<link rel="stylesheet" href="../css/style.css"></head>
<body class="page-delete">
<div id="my-popup" popover>
    <h3>Confirmation</h3>
    <p>Voulez-vous vraiment supprimer cette réservation ?</p>

    <form action="delete.php" method="POST">
        <input type="hidden" name="id" value="<?= htmlspecialchars((string)$id) ?>">
        <button type="submit" name="delete">Oui, supprimer</button>
    </form>

    <button popovertarget="my-popup" popovertargetaction="hide" type="button">
        Annuler
    </button>
</div>

<button popovertarget="my-popup" type="button">Supprimer</button>

</body>
</html>
