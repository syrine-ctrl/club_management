<?php
/**
 * CLUB CONNECT - Gestion des Catégories (Admin)
 */

session_start();
require "config.php";

// Vérification admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// --- GESTION DES ACTIONS CRUD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // AJOUTER une catégorie
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $name = trim($_POST['name']);
        $icon = trim($_POST['icon']) ?: 'fa-folder';

        if (empty($name)) {
            $error = "Le nom de la catégorie est obligatoire.";
        } else {
            try {
                // Vérifier si la catégorie existe déjà
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                $stmt->execute([$name]);
                if ($stmt->fetch()) {
                    $error = "Cette catégorie existe déjà.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
                    $stmt->execute([$name, $icon]);

                    // Log
                    $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, action_type, entity_type, description) VALUES (?, 'create', 'category', 'A créé la catégorie \"$name\"')");
                    $stmt->execute([$_SESSION['user_id']]);

                    $success = "Catégorie ajoutée avec succès!";
                }
            } catch (PDOException $e) {
                $error = "Erreur: " . $e->getMessage();
            }
        }
    }

    // MODIFIER une catégorie
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $icon = trim($_POST['icon']) ?: 'fa-folder';

        if (empty($name)) {
            $error = "Le nom de la catégorie est obligatoire.";
        } else {
            try {
                // Récupérer ancien nom pour le log
                $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $oldName = $stmt->fetchColumn();

                $stmt = $pdo->prepare("UPDATE categories SET name = ?, icon = ? WHERE id = ?");
                $stmt->execute([$name, $icon, $id]);

                // Log
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, action_type, entity_type, entity_id, description) VALUES (?, 'update', 'category', ?, 'A modifié la catégorie \"$oldName\"')");
                $stmt->execute([$_SESSION['user_id'], $id]);

                $success = "Catégorie modifiée avec succès!";
            } catch (PDOException $e) {
                $error = "Erreur: " . $e->getMessage();
            }
        }
    }

    // SUPPRIMER une catégorie
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];

        try {
            // Vérifier si la catégorie a des clubs
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM clubs WHERE id_category = ?");
            $stmt->execute([$id]);
            $clubCount = $stmt->fetchColumn();

            if ($clubCount > 0) {
                $error = "Impossible de supprimer: cette catégorie contient $clubCount club(s).";
            } else {
                // Récupérer nom pour le log
                $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $catName = $stmt->fetchColumn();

                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);

                // Log
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, action_type, entity_type, entity_id, description) VALUES (?, 'delete', 'category', ?, 'A supprimé la catégorie \"$catName\"')");
                $stmt->execute([$_SESSION['user_id'], $id]);

                $success = "Catégorie supprimée avec succès!";
            }
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// --- RÉCUPÉRATION DES CATÉGORIES ---
try {
    $stmt = $pdo->query("
        SELECT c.*,
               COUNT(DISTINCT cl.id) as club_count,
               COUNT(DISTINCT e.id) as event_count
        FROM categories c
        LEFT JOIN clubs cl ON c.id = cl.id_category AND cl.status = 'actif'
        LEFT JOIN events e ON cl.id = e.id_club
        GROUP BY c.id
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
    $error = "Erreur de base de données: " . $e->getMessage();
}

// Récupérer données pour modification
$editCategory = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Catégories</title>

    <!-- Feuille de styles principale -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Libraries -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Script principal -->
    <script src="js/script.js"></script>
</head>
<body class="bg-slate-50 font-sans text-slate-800">

    <!-- Navigation -->
    <nav class="bg-white border-b border-slate-100 px-6 py-3 flex justify-between items-center sticky top-0 z-40">
        <div class="flex items-center gap-6">
            <a href="dashboard.php" class="flex items-center gap-2">
                <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 text-white"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-indigo-600">CLUB CONNECT</h1>
            </a>
            <div class="hidden md:flex gap-5 text-sm font-medium text-slate-500">
                <a href="dashboard.php" class="hover:text-indigo-600 transition">Vue d'ensemble</a>
                <a href="categories.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1">Catégories</a>
                <a href="clubs.php" class="hover:text-indigo-600 transition">Clubs</a>
                <a href="events.php" class="hover:text-indigo-600 transition">Événements</a>
                <a href="requests.php" class="hover:text-indigo-600 transition">Demandes</a>
                <a href="activity_logs.php" class="hover:text-indigo-600 transition">Activités</a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <a href="../logout.php" class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-500 rounded-lg transition" title="Déconnexion">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </div>
    </nav>

    <main class="p-6 max-w-[1400px] mx-auto">

        <!-- Messages -->
        <?php if ($success): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2 fade-in">
                <i class="fa fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2 fade-in">
                <i class="fa fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- En-tête -->
        <div class="flex justify-between items-center mb-6 fade-in">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Gestion des Catégories</h2>
                <p class="text-slate-500">Organisez vos clubs par catégories</p>
            </div>
            <button onclick="openModal('addModal')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-xl font-semibold flex items-center gap-2 transition">
                <i class="fa fa-plus"></i> Nouvelle Catégorie
            </button>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 fade-in">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-indigo-600"><?= count($categories) ?></p>
                <p class="text-sm text-slate-500">Total Catégories</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-emerald-600">
                    <?= array_sum(array_column($categories, 'club_count')) ?>
                </p>
                <p class="text-sm text-slate-500">Clubs Actifs</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-amber-600">
                    <?= array_sum(array_column($categories, 'event_count')) ?>
                </p>
                <p class="text-sm text-slate-500">Événements</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-rose-600">
                    <?= count(array_filter($categories, fn($c) => $c['club_count'] == 0)) ?>
                </p>
                <p class="text-sm text-slate-500">Sans Clubs</p>
            </div>
        </div>

        <!-- Liste des catégories -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden fade-in">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Catégorie</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Icône</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Clubs</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Événements</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($categories as $cat): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold">
                                            <?= strtoupper(substr($cat['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-700"><?= htmlspecialchars($cat['name']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <i class="fa <?= htmlspecialchars($cat['icon']) ?> text-xl text-slate-400"></i>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-3 py-1 rounded-full text-sm font-semibold <?= $cat['club_count'] > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                        <?= $cat['club_count'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-3 py-1 rounded-full text-sm font-semibold <?= $cat['event_count'] > 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-500' ?>">
                                        <?= $cat['event_count'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button onclick='openEditModal(<?= json_encode($cat) ?>)' class="p-2 hover:bg-indigo-50 text-slate-400 hover:text-indigo-600 rounded-lg transition" title="Modifier">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <form method="POST" onsubmit="return confirm('Voulez-vous vraiment supprimer cette catégorie?')" class="inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                            <button type="submit" class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded-lg transition <?= $cat['club_count'] > 0 ? 'opacity-50 cursor-not-allowed' : '' ?>"
                                                    title="<?= $cat['club_count'] > 0 ? 'Impossible (catégorie utilisée)' : 'Supprimer' ?>"
                                                    <?= $cat['club_count'] > 0 ? 'disabled' : '' ?>>
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                    <i class="fa fa-folder-open text-4xl mb-3"></i>
                                    <p>Aucune catégorie créée</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Ajout -->
    <div id="addModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-3xl p-6 w-full max-w-md mx-4 fade-in">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold">Nouvelle Catégorie</h3>
                <button onclick="closeModal('addModal')" class="p-2 hover:bg-slate-100 rounded-lg">
                    <i class="fa fa-times text-slate-400"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nom de la catégorie *</label>
                        <input type="text" name="name" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Ex: Sport, Culture...">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Icône (Font Awesome)</label>
                        <select name="icon" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="fa-folder">Dossier</option>
                            <option value="fa-soccer-ball">Sport</option>
                            <option value="fa-theater-masks">Culture</option>
                            <option value="fa-laptop-code">Technologie</option>
                            <option value="fa-palette">Arts</option>
                            <option value="fa-flask">Sciences</option>
                            <option value="fa-music">Musique</option>
                            <option value="fa-gamepad">Jeux</option>
                            <option value="fa-briefcase">Entrepreneuriat</option>
                            <option value="fa-book">Éducation</option>
                            <option value="fa-heart">Santé</option>
                            <option value="fa-globe">Voyage</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Choisissez une icône Font Awesome</p>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeModal('addModal')" class="flex-1 px-4 py-3 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition font-semibold">
                        Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modification -->
    <div id="editModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-3xl p-6 w-full max-w-md mx-4 fade-in">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold">Modifier la Catégorie</h3>
                <button onclick="closeModal('editModal')" class="p-2 hover:bg-slate-100 rounded-lg">
                    <i class="fa fa-times text-slate-400"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nom de la catégorie *</label>
                        <input type="text" name="name" id="editName" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Icône (Font Awesome)</label>
                        <select name="icon" id="editIcon" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="fa-folder">Dossier</option>
                            <option value="fa-soccer-ball">Sport</option>
                            <option value="fa-theater-masks">Culture</option>
                            <option value="fa-laptop-code">Technologie</option>
                            <option value="fa-palette">Arts</option>
                            <option value="fa-flask">Sciences</option>
                            <option value="fa-music">Musique</option>
                            <option value="fa-gamepad">Jeux</option>
                            <option value="fa-briefcase">Entrepreneuriat</option>
                            <option value="fa-book">Éducation</option>
                            <option value="fa-heart">Santé</option>
                            <option value="fa-globe">Voyage</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeModal('editModal')" class="flex-1 px-4 py-3 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition font-semibold">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function openModal(id) {
            document.getElementById(id).classList.remove('hidden');
        }

        function closeModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        function openEditModal(category) {
            document.getElementById('editId').value = category.id;
            document.getElementById('editName').value = category.name;
            document.getElementById('editIcon').value = category.icon;
            openModal('editModal');
        }

        // Fermer modal en cliquant à l'extérieur
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        });
    </script>
</body>
</html>
