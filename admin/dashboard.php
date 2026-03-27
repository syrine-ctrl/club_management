<?php
// Inclure la config pour la connexion DB (chemin relatif vers club_management/config.php)
require_once('../config.php'); 
session_start();

// Protection : si pas d'admin, redirection
// if(!isset($_SESSION['admin'])) { header('Location: ../login.php'); }
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>MENU - Club Connect</title>
    <link rel="stylesheet" href="css/style.css">
    <!-- FontAwesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h3>CLUB CONNECT</h3>
            <small>MENU</small>
        </div>
        <ul class="menu">
            <li class="active"><a href="dashboard.php"><i class="fas fa-home"></i> Accueil</a></li>
            <li><a href="#"><i class="fas fa-th-list"></i> Catégories</a></li>
            <li><a href="#"><i class="fas fa-users"></i> Clubs</a></li>
            <li><a href="#"><i class="fas fa-calendar-alt"></i> Événements</a></li>
            <li><a href="#"><i class="fas fa-user-shield"></i> Utilisateurs</a></li>
            <li><a href="#"><i class="fas fa-cog"></i> Paramètres</a></li>
            <li style="margin-top: 50px;"><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header-top">
            <h1>Bienvenue!</h1>
            <div class="user-info">
                <span><i class="fas fa-user-circle"></i> Admin</span>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="card">
                <h3>Nouveaux Clubs</h3>
                <p>2</p>
                <span style="color: green;">+15%</span>
            </div>
            <div class="card">
                <h3>Événements</h3>
                <p>5</p>
                <span style="color: red;">-5%</span>
            </div>
            <div class="card">
                <h3>Utilisateurs</h3>
                <p>120</p>
                <span style="color: green;">+8%</span>
            </div>
        </div>

        <!-- Tableau des demandes -->
        <div class="card">
            <h2>Dernières Demandes de Club</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Club</th>
                        <th>Organisateur</th>
                        <th>Catégorie</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Acrobates Club</td>
                        <td>Sofiane</td>
                        <td>Sport</td>
                        <td>
                            <button class="btn btn-accept">Accepter</button>
                            <button class="btn btn-refuse">Refuser</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>