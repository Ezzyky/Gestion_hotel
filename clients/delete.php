<?php
include "../utils/admin_check.php";
include "../utils/auth.php";
if (isset($_POST["delete"])) {

if (isset($_GET['id']) && !empty($_GET['id'])) {
$id = (int) $_GET['id']; 
$stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
$stmt->execute([$id]);}
header("Location: index.php");
exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de suppression</title>
<link rel="stylesheet" href="../css/style.css"></head>
<body class="page-delete"><div id="my-popup" popover>
    <h3>Confirmation</h3>

    <p>Voulez-vous vraiment supprimer cette chambre ?</p>

    <form action="delete.php" method="POST">

        <input type="hidden" name="id"
               value="<?= htmlspecialchars($_GET['id'] ?? '') ?>">

        <button type="submit" name="delete">
            Oui, supprimer
        </button>

    </form>

    <button popovertarget="my-popup"
            popovertargetaction="hide"
            type="button">
        Annuler
    </button>
</div>

<button popovertarget="my-popup" type="button">
    Supprimer
</button>

</body>
</html>
