<?php
include "utils/admin_check.php";
include "utils/auth.php";

$stmt = $pdo->query("SELECT COUNT(*) FROM clients");
$totalClients = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM chambres");
$totalChambres = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM chambres WHERE status = 'disponible'");
$chambresDisponibles = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM reservations");
$totalReservations = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'en_attente'");
$reservationsAttente = $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT reservations.*, clients.nom, clients.prenom, chambres.numero_chambre
    FROM reservations
    INNER JOIN clients ON reservations.client_id = clients.id
    INNER JOIN chambres ON reservations.room_id = chambres.id
    ORDER BY reservations.id DESC
    LIMIT 5
");
$recentReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gestion Hôtel</title>
    <link rel="stylesheet" href="css/style.css?v=2">
</head>
<body class="page-dashboard">

<nav class="sidebar">
    <a href="dashboard.php" class="link-dashboard">Dashboard</a>
    <a href="clients/index.php" class="link-clients">Clients</a>
    <ul>
        <li><a href="clients/Ajouter.php">Ajouter un client</a></li>
    </ul>
    <a href="chambres/index.php" class="link-chambres">Chambres</a>
    <ul>
        <li><a href="chambres/ajouter.php">Ajouter une chambre</a></li>
    </ul>
    <a href="reservations/index.php">Reservations</a>
    <ul>
        <li><a href="reservations/Ajouter.php">Ajouter une réservation</a></li>
    </ul>
        <a href="auth/logout.php">log out</a>

</nav>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1>Dashboard</h1>
            <p>Bienvenue dans votre espace de gestion</p>
        </div>

        <div class="admin-info">
            <div class="admin-avatar">A</div>
            <div>
                <strong>Administrateur</strong>
                <span>Admin</span>
            </div>
        </div>
    </header>

    <section class="welcome">
        <div>
            <h2>Bienvenue sur HotelManager</h2>
            <p>Gérez facilement vos clients, vos chambres et vos réservations.</p>
        </div>
        <div class="welcome-icon">🏨</div>
    </section>

    <section class="section">
        <div class="section-heading">
            <div>
                <h2>Vue générale</h2>
                <p>Résumé de votre établissement</p>
            </div>
        </div>

        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon blue">♙</div>
                <div class="stat-info">
                    <p>Total clients</p>
                    <h3><?= $totalClients ?></h3>
                    <a href="clients/index.php">Voir les clients →</a>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">▣</div>
                <div class="stat-info">
                    <p>Total chambres</p>
                    <h3><?= $totalChambres ?></h3>
                    <a href="chambres/index.php">Voir les chambres →</a>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">✓</div>
                <div class="stat-info">
                    <p>Chambres disponibles</p>
                    <h3><?= $chambresDisponibles ?></h3>
                    <a href="chambres/index.php">Voir les disponibilités →</a>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">▤</div>
                <div class="stat-info">
                    <p>Total réservations</p>
                    <h3><?= $totalReservations ?></h3>
                    <a href="reservations/index.php">Voir les réservations →</a>
                </div>
            </div>

        </div>
    </section>

    <section class="section">
        <div class="section-heading">
            <div>
                <h2>Activité des réservations</h2>
                <p>État actuel des réservations</p>
            </div>
        </div>

        <div class="activity-card">
            <div class="activity-item">
                <div class="activity-icon orange">◷</div>
                <div>
                    <h3><?= $reservationsAttente ?></h3>
                    <p>Réservations en attente</p>
                </div>
            </div>

            <div class="activity-item">
                <div class="activity-icon green">✓</div>
                <div>
                    <h3><?= $chambresDisponibles ?></h3>
                    <p>Chambres disponibles</p>
                </div>
            </div>

            <div class="activity-item">
                <div class="activity-icon blue">▤</div>
                <div>
                    <h3><?= $totalReservations ?></h3>
                    <p>Réservations enregistrées</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-heading">
            <div>
                <h2>Dernières réservations</h2>
                <p>Les cinq dernières réservations enregistrées</p>
            </div>
            <a href="reservations/index.php" class="see-all">Voir tout →</a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Chambre</th>
                        <th>Arrivée</th>
                        <th>Départ</th>
                        <th>Prix total</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentReservations)): ?>
                        <?php foreach ($recentReservations as $reservation): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($reservation["id"]) ?></td>
                                <td><?= htmlspecialchars($reservation["nom"] . " " . $reservation["prenom"]) ?></td>
                                <td><?= htmlspecialchars($reservation["numero_chambre"]) ?></td>
                                <td><?= htmlspecialchars($reservation["date_arrivee"]) ?></td>
                                <td><?= htmlspecialchars($reservation["date_depart"]) ?></td>
                                <td><?= htmlspecialchars($reservation["prix_total"]) ?> DH</td>
                                <td>
                                    <span class="status <?= htmlspecialchars($reservation["status"]) ?>">
                                        <?= htmlspecialchars($reservation["status"]) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-message">Aucune réservation enregistrée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <footer>
        © <?= date("Y") ?> HotelManager - Gestion Hôtel
    </footer>

</main>

</body>
</html>