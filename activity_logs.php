<?php
/**
 * CLUB CONNECT - Journal d'Activités (Admin)
 */

session_start();
require "config.php";

// Vérification admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- FILTRES ---
$actionFilter = isset($_GET['action']) ? $_GET['action'] : 'all';
$entityFilter = isset($_GET['entity']) ? $_GET['entity'] : 'all';
$userFilter = isset($_GET['user']) ? (int)$_GET['user'] : 0;

$whereClause = [];
if ($actionFilter !== 'all') $whereClause[] = "al.action_type = '$actionFilter'";
if ($entityFilter !== 'all') $whereClause[] = "al.entity_type = '$entityFilter'";
if ($userFilter > 0) $whereClause[] = "al.id_user = $userFilter";

$whereSQL = !empty($whereClause) ? 'WHERE ' . implode(' AND ', $whereClause) : '';

// --- PAGINATION ---
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// --- RÉCUPÉRATION DES DONNÉES ---
try {
    $stmt = $pdo->query("SELECT * FROM users WHERE role IN ('admin', 'organisateur') ORDER BY username");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

try {
    // Total pour pagination
    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs");
    $totalLogs = $stmt->fetchColumn();
    $totalPages = ceil($totalLogs / $perPage);

    $query = "
        SELECT al.*,
               u.username,
               c.name as club_name,
               u2.username as target_username
        FROM activity_logs al
        LEFT JOIN users u ON al.id_user = u.id
        LEFT JOIN clubs c ON al.id_club = c.id
        LEFT JOIN users u2 ON c.id_owner = u2.id
        $whereSQL
        ORDER BY al.created_at DESC
        LIMIT $perPage OFFSET $offset
    ";
    $stmt = $pdo->query($query);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $logs = [];
    $totalPages = 1;
}

// Statistiques rapides
try {
    $stats = [];
    $stmt = $pdo->query("SELECT action_type, COUNT(*) as count FROM activity_logs GROUP BY action_type");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stats[$row['action_type']] = $row['count'];
    }
} catch (PDOException $e) {
    $stats = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Activités</title>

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
	<div id="loader" class="fixed inset-0 z-[100] bg-white flex items-center justify-center">
        	<div class="flex flex-col items-center">
            		<div class="w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
            		<p class="mt-4 font-bold text-indigo-600 tracking-widest">CLUBY.TN</p>
        	</div>
    	</div>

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
                <a href="dashboard.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Vue d'ensemble</a>
                <a href="categories.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="folder" class="w-4 h-4"></i> Catégories
                </a>
                <a href="clubs.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="users" class="w-4 h-4"></i> Clubs
                </a>
                <a href="events.php"class="hover:text-indigo-600transition flex items-center gap-1">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Événements
                </a>
                <a href="requests.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="inbox" class="w-4 h-4"></i> Demandes</a>
                <a href="activity_logs.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1 flex items-center gap-1">
                    <i data-lucide="activity" class="w-4 h-4"></i> Activités</a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <a href="logout.php" class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-500 rounded-lg transition">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </div>
    </nav>

    <main class="p-6 max-w-[1600px] mx-auto">

        <!-- En-tête -->
        <div class="mb-6 fade-in">
            <h2 class="text-2xl font-bold text-slate-800">Journal d'Activités</h2>
            <p class="text-slate-500">Historique des actions des organisateurs</p>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6 fade-in">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i class="fa fa-plus"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= $stats['create'] ?? 0 ?></p>
                        <p class="text-xs text-slate-400">Créations</p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">
                        <i class="fa fa-edit"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= $stats['update'] ?? 0 ?></p>
                        <p class="text-xs text-slate-400">Modifications</p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center">
                        <i class="fa fa-trash"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= $stats['delete'] ?? 0 ?></p>
                        <p class="text-xs text-slate-400">Suppressions</p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center">
                        <i class="fa fa-check"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= ($stats['validate'] ?? 0) + ($stats['activate'] ?? 0) ?></p>
                        <p class="text-xs text-slate-400">Validations</p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                        <i class="fa fa-ban"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= $stats['deactivate'] ?? 0 ?></p>
                        <p class="text-xs text-slate-400">Désactivations</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm mb-6 fade-in">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Action</label>
                    <select name="action" class="px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="all">Toutes</option>
                        <option value="create" <?= $actionFilter === 'create' ? 'selected' : '' ?>>Créations</option>
                        <option value="update" <?= $actionFilter === 'update' ? 'selected' : '' ?>>Modifications</option>
                        <option value="delete" <?= $actionFilter === 'delete' ? 'selected' : '' ?>>Suppressions</option>
                        <option value="validate" <?= $actionFilter === 'validate' ? 'selected' : '' ?>>Validations</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Entité</label>
                    <select name="entity" class="px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="all">Toutes</option>
                        <option value="club" <?= $entityFilter === 'club' ? 'selected' : '' ?>>Clubs</option>
                        <option value="event" <?= $entityFilter === 'event' ? 'selected' : '' ?>>Événements</option>
                        <option value="category" <?= $entityFilter === 'category' ? 'selected' : '' ?>>Catégories</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Utilisateur</label>
                    <select name="user" class="px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="0">Tous</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>" <?= $userFilter === $user['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition font-semibold">
                    Filtrer
                </button>
                <a href="activity_logs.php" class="px-4 py-2 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                    Réinitialiser
                </a>
            </form>
        </div>

        <!-- Liste des activités -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden fade-in">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Action</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Utilisateur</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Description</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Club</th>
                            <th class="text-left px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4">
                                    <?php
                                    $actionConfig = [
                                        'create' => ['class' => 'bg-emerald-100 text-emerald-700', 'icon' => 'fa-plus', 'label' => 'Créé'],
                                        'update' => ['class' => 'bg-amber-100 text-amber-700', 'icon' => 'fa-edit', 'label' => 'Modifié'],
                                        'delete' => ['class' => 'bg-rose-100 text-rose-700', 'icon' => 'fa-trash', 'label' => 'Supprimé'],
                                        'validate' => ['class' => 'bg-indigo-100 text-indigo-700', 'icon' => 'fa-check', 'label' => 'Validé'],
                                        'activate' => ['class' => 'bg-emerald-100 text-emerald-700', 'icon' => 'fa-check', 'label' => 'Activé'],
                                        'deactivate' => ['class' => 'bg-slate-200 text-slate-600', 'icon' => 'fa-ban', 'label' => 'Désactivé']
                                    ];
                                    $config = $actionConfig[$log['action_type']] ?? ['class' => 'bg-slate-100 text-slate-600', 'icon' => 'fa-circle', 'label' => $log['action_type']];
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1 <?= $config['class'] ?>">
                                        <i class="fa <?= $config['icon'] ?>"></i>
                                        <?= $config['label'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs">
                                            <?= strtoupper(substr($log['username'], 0, 1)) ?>
                                        </div>
                                        <span class="text-sm font-semibold"><?= htmlspecialchars($log['username']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-slate-700"><?= htmlspecialchars($log['description']) ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-slate-500"><?= htmlspecialchars($log['club_name'] ?: 'N/A') ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-slate-500"><?= date('d/m/Y', strtotime($log['created_at'])) ?></p>
                                    <p class="text-xs text-slate-400"><?= date('H:i', strtotime($log['created_at'])) ?></p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                    <i class="fa fa-history text-4xl mb-3"></i>
                                    <p>Aucune activité enregistrée</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="px-6 py-4 border-t border-slate-100 flex justify-between items-center">
                    <p class="text-sm text-slate-500">
                        Affichage <?= (($page - 1) * $perPage) + 1 ?> - <?= min($page * $perPage, $totalLogs) ?> sur <?= $totalLogs ?>
                    </p>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&action=<?= $actionFilter ?>&entity=<?= $entityFilter ?>&user=<?= $userFilter ?>"
                               class="px-3 py-2 border border-slate-200 rounded-lg hover:bg-slate-50 transition">
                                <i class="fa fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <a href="?page=<?= $i ?>&action=<?= $actionFilter ?>&entity=<?= $entityFilter ?>&user=<?= $userFilter ?>"
                               class="px-3 py-2 border rounded-lg transition <?= $i === $page ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-200 hover:bg-slate-50' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1 ?>&action=<?= $actionFilter ?>&entity=<?= $entityFilter ?>&user=<?= $userFilter ?>"
                               class="px-3 py-2 border border-slate-200 rounded-lg hover:bg-slate-50 transition">
                                <i class="fa fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        lucide.createIcons();

// Masquer le loader après chargement
        window.addEventListener('load', () => {
            const loader = document.getElementById('loader');
            loader.style.opacity = '0';
            setTimeout(() => loader.style.visibility = 'hidden', 500);
        });
    </script>
</body>
</html>
