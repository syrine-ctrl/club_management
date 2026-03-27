<?php
require_once('../config.php'); 
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

try {
    $stmt1 = $pdo->query("SELECT COUNT(*) FROM clubs WHERE status = 'en_attente'");
    $countPending = $stmt1->fetchColumn();

    $stmt2 = $pdo->query("SELECT COUNT(*) FROM users");
    $countUsers = $stmt2->fetchColumn();

    $stmt3 = $pdo->query("SELECT COUNT(*) FROM categories");
    $countCats = $stmt3->fetchColumn();

    $stmt4 = $pdo->query("SELECT * FROM clubs ORDER BY created_at DESC LIMIT 5");
    $recentClubs = $stmt4->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentClubs = [];
    $countPending = 0; $countUsers = 0; $countCats = 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Club Connect</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* --- LE BOUTON DE NOTIFICATION ATTIRANT --- */
        .notification-box {
            position: relative;
            background: #4361ee;
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1001;
        }

        /* L'ANIMATION FLASH / LUMIÈRE (Seulement s'il y a des notifs) */
        .pulse-active {
            animation: pulse-animation 2s infinite;
        }

        @keyframes pulse-animation {
            0% { box-shadow: 0 0 0 0 rgba(67, 97, 238, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(67, 97, 238, 0); }
            100% { box-shadow: 0 0 0 0 rgba(67, 97, 238, 0); }
        }

        .badge-notif {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444; /* Rouge flash */
            color: white;
            font-size: 0.75rem;
            font-weight: bold;
            padding: 2px 7px;
            border-radius: 50%;
            border: 2px solid white;
        }

        /* --- STYLE DU DROPDOWN --- */
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 55px;
            width: 280px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            border: 1px solid #f1f5f9;
            overflow: hidden;
            animation: fadeInDown 0.3s ease;
        }

        .dropdown-content.show { display: block; }

        .notif-item {
            display: flex;
            align-items: center;
            padding: 15px;
            text-decoration: none;
            color: #1e293b;
            gap: 12px;
            transition: 0.2s;
        }

        .notif-item:hover { background: #f8fafc; }

        /* --- AVATAR --- */
        .admin-profile { display: flex; align-items: center; gap: 12px; margin-left: 10px; }
        .avatar-circle {
            background: #4361ee;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h3>CLUB CONNECT</h3>
            <small>ADMINISTRATION</small>
        </div>
        <ul class="menu">
            <li class="active"><a href="dashboard.php"><i class="fas fa-home"></i> Accueil</a></li>
            <li><a href="categories.php"><i class="fas fa-th-list"></i> Catégories</a></li> 
            <li><a href="clubs.php"><i class="fas fa-users"></i> Clubs</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        
        <div class="top-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Rechercher...">
            </div>
            
            <div class="top-bar-right">
                <!-- LE BOUTON NOTIFICATION -->
                <div class="notifications-dropdown" style="position: relative;">
                    <div class="notification-box <?php echo ($countPending > 0) ? 'pulse-active' : ''; ?>" id="notifBtn">
                        <i class="fas fa-bell"></i>
                        <?php if($countPending > 0): ?>
                            <span class="badge-notif"><?php echo $countPending; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="dropdown-content" id="notifDropdown">
                        <div style="padding: 12px 15px; font-weight: 700; border-bottom: 1px solid #eee;">Notifications</div>
                        <?php if($countPending > 0): ?>
                            <a href="clubs.php" class="notif-item">
                                <i class="fas fa-clock" style="color: #f59e0b;"></i>
                                <span><strong><?php echo $countPending; ?></strong> club(s) attendent validation</span>
                            </a>
                        <?php else: ?>
                            <div style="padding: 20px; text-align: center; color: #94a3b8;">Aucune alerte</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- LE PROFIL -->
                <div class="admin-profile">
                    <div class="avatar-circle">AD</div>
                    <span style="font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-grid">
            <div class="card">
                <h3>Clubs en attente</h3>
                <p style="color: #f59e0b;"><?php echo $countPending; ?></p>
                <span><i class="fas fa-pause-circle"></i> En pause</span>
            </div>
            <div class="card">
                <h3>Catégories</h3>
                <p><?php echo $countCats; ?></p>
                <span><i class="fas fa-list"></i> Total</span>
            </div>
            <div class="card">
                <h3>Utilisateurs</h3>
                <p><?php echo $countUsers; ?></p>
                <span style="color: green;"><i class="fas fa-check-circle"></i> Inscrits</span>
            </div>
        </div>

        <!-- TABLEAU -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                 <h2><i class="fas fa-history"></i> Activités récentes</h2>
                <a href="clubs.php" class="btn btn-primary" style="font-size: 0.8rem;">Tout voir</a>
            </div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom du Club</th>
                        <th>Statut</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recentClubs as $club): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($club['name']); ?></strong></td>
                        <td>
                            <span class="badge" style="background-color: <?php echo ($club['status'] == 'en_attente' ? '#f59e0b' : ($club['status'] == 'accepte' ? '#10b981' : '#ef4444')); ?>; color: white; padding: 4px 12px; border-radius: 50px; font-size: 0.75rem;">
                                <?php echo ucfirst($club['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($club['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Gestion du clic sur la notification
        const btn = document.getElementById('notifBtn');
        const dropdown = document.getElementById('notifDropdown');

        btn.onclick = function(e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
        }

        window.onclick = function() {
            dropdown.classList.remove('show');
        }
    </script>
</body>
</html>