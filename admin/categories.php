<?php
session_start();
require '../config.php';

// 1. Logique d'ajout de catégorie
if(isset($_POST['add_category'])){
    $name = $_POST['cat_name'];
    $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
    $stmt->execute([$name]);
    header("Location: categories.php?success=1");
}

// 2. Récupération des catégories existantes
$stmt = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM clubs WHERE id_category = c.id) as total_clubs FROM categories c");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Catégories - Club Connect</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

    <!-- Sidebar (identique au dashboard) -->
    <div class="sidebar">
        <div class="sidebar-header"><h3>CLUB CONNECT</h3></div>
<ul class="menu">
    <li><a href="dashboard.php"><i class="fas fa-home"></i> Accueil</a></li>
    <li class="active"><a href="categories.php"><i class="fas fa-th-list"></i> Catégories</a></li>
    <li><a href="clubs.php"><i class="fas fa-users"></i> Clubs</a></li>
    <li><a href="../logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
</ul>
        </ul>
    </div>

    <div class="main-content">
        <div class="header-top">
            <h1>Gestion des Catégories</h1>
            <!-- Bouton pour déclencher l'ajout -->
            <button class="btn btn-accept" onclick="document.getElementById('add-form').style.display='block'">
                <i class="fas fa-plus"></i> Nouvelle Catégorie
            </button>
        </div>

        <!-- Formulaire d'ajout (caché par défaut) -->
        <div id="add-form" class="card" style="display:none; margin-bottom: 20px; border: 1px solid var(--primary);">
            <h3>Ajouter une nouvelle catégorie</h3>
            <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                <input type="text" name="cat_name" placeholder="Nom de la catégorie (ex: Musique)" required 
                       style="flex:1; padding: 10px; border-radius: 8px; border: 1px solid #ddd;">
                <button type="submit" name="add_category" class="btn btn-accept">Enregistrer</button>
                <button type="button" class="btn btn-refuse" onclick="document.getElementById('add-form').style.display='none'">Annuler</button>
            </form>
        </div>

        <!-- Tableau des catégories -->
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom de la Catégorie</th>
                        <th>Nombre de Clubs</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($categories as $cat): ?>
                    <tr>
                        <td>#<?php echo $cat['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                        <td><span class="badge"><?php echo $cat['total_clubs']; ?> clubs</span></td>
                        <td>
                            <a href="edit_cat.php?id=<?php echo $cat['id']; ?>" class="btn-icon" style="color: var(--primary);"><i class="fas fa-edit"></i></a>
                            <a href="delete_cat.php?id=<?php echo $cat['id']; ?>" class="btn-icon" style="color: var(--refuse); margin-left:10px;" onclick="return confirm('Supprimer cette catégorie ?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .badge {
            background: #e0e7ff;
            color: var(--primary);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .btn-icon { font-size: 1.2rem; text-decoration: none; }
    </style>
</body>
</html>