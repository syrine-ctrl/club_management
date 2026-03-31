<?php
/**
 * CLUB CONNECT - Gestion des Clubs (Admin)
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

// --- GESTION DES ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Activer/Désactiver un club
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $id = (int)$_POST['id'];
        $newStatus = $_POST['new_status'];

        try {
            $stmt = $pdo->prepare("UPDATE clubs SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);

            // Log
            $actionType = ($newStatus === 'actif') ? 'activate' : 'deactivate';
            $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, '$actionType', 'club', ?, 'A " . ($newStatus === 'actif' ? 'activé' : 'désactivé') . " le club')");
            $stmt->execute([$_SESSION['user_id'], $id, $id]);

            $success = "Club " . ($newStatus === 'actif' ? 'activé' : 'désactivé') . " avec succès!";
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }

    // Modifier un club
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $category = (int)$_POST['id_category'];

        try {
            $stmt = $pdo->prepare("UPDATE clubs SET name = ?, description = ?, id_category = ? WHERE id = ?");
            $stmt->execute([$name, $description, $category, $id]);

            // Log
            $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, 'update', 'club', ?, 'A modifié le club \"$name\"')");
            $stmt->execute([$_SESSION['user_id'], $id, $id]);

            $success = "Club modifié avec succès!";
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// --- FILTRES ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$whereClause = '';

switch ($filter) {
    case 'actif':
        $whereClause = " WHERE c.status = 'actif'";
        break;
    case 'en_attente':
        $whereClause = " WHERE c.status = 'en_attente'";
        break;
    case 'desactive':
        $whereClause = " WHERE c.status = 'desactive'";
        break;
    case 'refuse':
        $whereClause = " WHERE c.status = 'refuse'";
        break;
}

// --- RÉCUPÉRATION DES CLUBS ---
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

try {
    $query = "
        SELECT c.*,
               u.username as owner_name,
               cat.name as category_name,
               COUNT(DISTINCT e.id) as event_count,
               COALESCE(cs.total_participants, 0) as total_participants,
               COALESCE(cs.avg_rating, 0) as avg_rating
        FROM clubs c
        LEFT JOIN users u ON c.id_owner = u.id
        LEFT JOIN categories cat ON c.id_category = cat.id
        LEFT JOIN events e ON c.id = e.id_club
        LEFT JOIN club_stats cs ON c.id = cs.id_club
        $whereClause
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ";
    $stmt = $pdo->query($query);
    $clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $clubs = [];
    $error = "Erreur: " . $e->getMessage();
}

// Statistiques
try {
    $stats = [
        'total' => 0,
        'actif' => 0,
        'en_attente' => 0,
        'desactive' => 0
    ];

    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM clubs GROUP BY status");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stats['total'] += $row['count'];
        if ($row['status'] === 'actif') $stats['actif'] = $row['count'];
        if ($row['status'] === 'en_attente') $stats['en_attente'] = $row['count'];
        if ($row['status'] === 'desactive') $stats['desactive'] = $row['count'];
    }
} catch (PDOException $e) {}

// Récupérer club pour modification
$editClub = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM clubs WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $editClub = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Clubs</title>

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
                <a href="categories.php" class="hover:text-indigo-600 transition">Catégories</a>
                <a href="clubs.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1">Clubs</a>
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

    <main class="p-6 max-w-[1600px] mx-auto">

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
        <div class="mb-6 fade-in">
            <h2 class="text-2xl font-bold text-slate-800">Gestion des Clubs</h2>
            <p class="text-slate-500">Vue et gestion de tous les clubs</p>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 fade-in">
            <a href="?filter=all" class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:border-indigo-200 transition <?= $filter === 'all' ? 'border-indigo-500' : '' ?>">
                <p class="text-3xl font-bold text-indigo-600"><?= $stats['total'] ?></p>
                <p class="text-sm text-slate-500">Total Clubs</p>
            </a>
            <a href="?filter=actif" class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:border-emerald-200 transition <?= $filter === 'actif' ? 'border-emerald-500' : '' ?>">
                <p class="text-3xl font-bold text-emerald-600"><?= $stats['actif'] ?></p>
                <p class="text-sm text-slate-500">Clubs Actifs</p>
            </a>
            <a href="?filter=en_attente" class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:border-amber-200 transition <?= $filter === 'en_attente' ? 'border-amber-500' : '' ?>">
                <p class="text-3xl font-bold text-amber-600"><?= $stats['en_attente'] ?></p>
                <p class="text-sm text-slate-500">En Attente</p>
            </a>
            <a href="?filter=desactive" class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm hover:border-slate-300 transition <?= $filter === 'desactive' ? 'border-slate-500' : '' ?>">
                <p class="text-3xl font-bold text-slate-600"><?= $stats['desactive'] ?></p>
                <p class="text-sm text-slate-500">Désactivés</p>
            </a>
        </div>

        <!-- Liste des clubs -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden fade-in">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Club</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Catégorie</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Organisateur</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Événements</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Participants</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Note</th>
                            <th class="text-center px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($clubs as $club): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-lg overflow-hidden">
                                            <?php if ($club['logo']): ?>
                                                <img src="<?= htmlspecialchars($club['logo']) ?>" alt="" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <?= strtoupper(substr($club['name'], 0, 1)) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-700"><?= htmlspecialchars($club['name']) ?></p>
                                            <p class="text-xs text-slate-400 truncate max-w-[200px]"><?= htmlspecialchars(substr($club['description'], 0, 60)) ?>...</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 bg-slate-100 rounded-full text-xs font-semibold text-slate-600">
                                        <?= htmlspecialchars($club['category_name'] ?: 'Non classé') ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-slate-700"><?= htmlspecialchars($club['owner_name'] ?: 'N/A') ?></p>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php
                                    $statusConfig = [
                                        'actif' => ['class' => 'bg-emerald-100 text-emerald-700', 'label' => 'Actif'],
                                        'en_attente' => ['class' => 'bg-amber-100 text-amber-700', 'label' => 'En attente'],
                                        'desactive' => ['class' => 'bg-slate-200 text-slate-600', 'label' => 'Désactivé'],
                                        'refuse' => ['class' => 'bg-rose-100 text-rose-700', 'label' => 'Refusé']
                                    ];
                                    $config = $statusConfig[$club['status']] ?? $statusConfig['en_attente'];
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $config['class'] ?>">
                                        <?= $config['label'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="font-bold text-slate-700"><?= $club['event_count'] ?></span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="font-bold text-slate-700"><?= $club['total_participants'] ?></span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php if ($club['avg_rating'] > 0): ?>
                                        <div class="flex items-center justify-center gap-1 text-amber-500">
                                            <i class="fa fa-star text-xs"></i>
                                            <span class="font-bold"><?= number_format($club['avg_rating'], 1) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <?php if ($club['status'] === 'actif'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?= $club['id'] ?>">
                                                <input type="hidden" name="new_status" value="desactive">
                                                <button type="submit" class="p-2 hover:bg-slate-200 text-slate-500 hover:text-slate-700 rounded-lg transition" title="Désactiver">
                                                    <i class="fa fa-ban"></i>
                                                </button>
                                            </form>
                                        <?php elseif ($club['status'] === 'desactive'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?= $club['id'] ?>">
                                                <input type="hidden" name="new_status" value="actif">
                                                <button type="submit" class="p-2 hover:bg-emerald-50 text-slate-500 hover:text-emerald-600 rounded-lg transition" title="Activer">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <button onclick='openEditModal(<?= json_encode($club) ?>)' class="p-2 hover:bg-indigo-50 text-slate-400 hover:text-indigo-600 rounded-lg transition" title="Modifier">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($clubs)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    <i class="fa fa-users text-4xl mb-3"></i>
                                    <p>Aucun club trouvé</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Modification -->
    <div id="editModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-3xl p-6 w-full max-w-lg mx-4 fade-in">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold">Modifier le Club</h3>
                <button onclick="closeModal('editModal')" class="p-2 hover:bg-slate-100 rounded-lg">
                    <i class="fa fa-times text-slate-400"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nom du club *</label>
                        <input type="text" name="name" id="editName" required class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Description</label>
                        <textarea name="description" id="editDescription" rows="3" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Catégorie</label>
                        <select name="id_category" id="editCategory" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Sélectionner...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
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

        function openEditModal(club) {
            document.getElementById('editId').value = club.id;
            document.getElementById('editName').value = club.name;
            document.getElementById('editDescription').value = club.description || '';
            document.getElementById('editCategory').value = club.id_category || '';
            openModal('editModal');
        }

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
