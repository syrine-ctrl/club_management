<?php
require '../config.php';
session_start();

// Protection de la page : seul l'admin peut entrer
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// --- LOGIQUE DE VALIDATION (Traitement PHP) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = ($_GET['action'] === 'accept') ? 'accepte' : 'refuse';
    
    $stmt = $pdo->prepare("UPDATE clubs SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    header("Location: clubs.php?msg=success");
    exit();
}

// Récupération des clubs en attente
$pendingClubs = $pdo->query("SELECT c.*, cat.name as category_name 
                            FROM clubs c 
                            LEFT JOIN categories cat ON c.id_category = cat.id 
                            WHERE c.status = 'en_attente' 
                            ORDER BY c.created_at DESC")->fetchAll();

// Récupération des clubs déjà acceptés
$activeClubs = $pdo->query("SELECT c.*, cat.name as category_name 
                           FROM clubs c 
                           LEFT JOIN categories cat ON c.id_category = cat.id 
                           WHERE c.status = 'accepte'")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Clubs - Admin</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">CLUB CONNECT</div>
        <ul class="menu">
            <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Catégories</a></li>
            <li class="active"><a href="clubs.php"><i class="fas fa-users"></i> Clubs</a></li>
            <li><a href="../logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header-top">
            <h1>Gestion des Clubs</h1>
            <div class="user-info">Admin: <strong><?php echo $_SESSION['username']; ?></strong></div>
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <div class="custom-toast show" style="position: relative; margin-bottom: 20px; transform: none; opacity: 1;">
                <i class="fas fa-check-circle"></i> Action effectuée avec succès !
            </div>
        <?php endif; ?>

        <!-- SECTION 1 : DEMANDES EN ATTENTE -->
        <div class="card" style="margin-bottom: 40px; border-left: 5px solid #f1c40f;">
            <h2 style="margin-top:0;"><i class="fas fa-clock"></i> Demandes en attente</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom du Club</th>
                        <th>Catégorie</th>
                        <th>Description</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingClubs as $club): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($club['name']); ?></strong></td>
                        <td><span class="badge"><?php echo $club['category_name'] ?: 'Sans catégorie'; ?></span></td>
                        <td><?php echo substr(htmlspecialchars($club['description']), 0, 50) . '...'; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($club['created_at'])); ?></td>
                        <td>
                            <a href="clubs.php?action=accept&id=<?php echo $club['id']; ?>" class="btn btn-accept">
                                <i class="fas fa-check"></i> Accepter
                            </a>
                            <a href="clubs.php?action=refuse&id=<?php echo $club['id']; ?>" class="btn btn-refuse">
                                <i class="fas fa-times"></i> Refuser
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; if(empty($pendingClubs)) echo "<tr><td colspan='5'>Aucune demande en attente.</td></tr>"; ?>
                </tbody>
            </table>
        </div>

        <!-- SECTION 2 : CLUBS ACTIFS -->
        <div class="card">
            <h2 style="margin-top:0;"><i class="fas fa-check-double"></i> Clubs déjà validés</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeClubs as $club): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($club['name']); ?></td>
                        <td><?php echo $club['category_name']; ?></td>
                        <td><span style="color: #22c55e; font-weight: bold;"><i class="fas fa-check"></i> Actif</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>