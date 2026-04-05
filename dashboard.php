<?php
/**
 * CLUB CONNECT - Dashboard Admin
 * Version améliorée avec connexion base de données
 */

session_start();
require "config.php";

// Vérification admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- RÉCUPÉRATION DES DONNÉES ---

// 1. Statistiques générales
try {
    // Total clubs actifs
    $stmt = $pdo->query("SELECT COUNT(*) FROM clubs WHERE status = 'actif'");
    $stats['clubs_actifs'] = $stmt->fetchColumn();

    // Total clubs en attente
    $stmt = $pdo->query("SELECT COUNT(*) FROM clubs WHERE status = 'en_attente'");
    $stats['clubs_en_attente'] = $stmt->fetchColumn();

    // Total utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'");
    $stats['utilisateurs'] = $stmt->fetchColumn();

    // Total catégories
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $stats['categories'] = $stmt->fetchColumn();

    // Total événements
    $stmt = $pdo->query("SELECT COUNT(*) FROM events");
    $stats['evenements'] = $stmt->fetchColumn();

    // Total participants (réservations confirmées)
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'confirmed'");
    $stats['participants'] = $stmt->fetchColumn();

    // Notifications non lues
    $stmt = $pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = FALSE");
    $stats['notifications'] = $stmt->fetchColumn();

    // Total clubs désactivés
    $stmt = $pdo->query("SELECT COUNT(*) FROM clubs WHERE status = 'desactive'");
    $stats['clubs_desactives'] = $stmt->fetchColumn();

    // Événements à venir
    $stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'recent'");
    $stats['evenements_recents'] = $stmt->fetchColumn();

    // Événements passés
    $stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'past'");
    $stats['evenements_passés'] = $stmt->fetchColumn();

} catch (PDOException $e) {
    $error = "Erreur de base de données: " . $e->getMessage();
}

// 2. Statistiques pour le graphique (7 derniers jours)
try {
    $stmt = $pdo->query("SELECT stat_date, page_views, unique_visitors FROM site_stats ORDER BY stat_date DESC LIMIT 7");
    $siteStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $chartLabels = [];
    $chartViews = [];
    $chartVisitors = [];

    foreach (array_reverse($siteStats) as $stat) {
        $chartLabels[] = date('D', strtotime($stat['stat_date']));
        $chartViews[] = $stat['page_views'];
        $chartVisitors[] = $stat['unique_visitors'];
    }
} catch (PDOException $e) {
    $chartLabels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
    $chartViews = [120, 150, 180, 200, 170, 220, 250];
    $chartVisitors = [45, 52, 60, 70, 58, 75, 80];
}

// 3. Clubs en attente de validation
try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.username as owner_name, cat.name as category_name
        FROM clubs c
        LEFT JOIN users u ON c.id_owner = u.id
        LEFT JOIN categories cat ON c.id_category = cat.id
        WHERE c.status = 'en_attente'
        ORDER BY c.created_at DESC
    ");
    $stmt->execute();
    $pendingClubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pendingClubs = [];
}

// 4. Activités récentes
try {
    $stmt = $pdo->query("
        SELECT al.*, u.username, c.name as club_name
        FROM activity_logs al
        LEFT JOIN users u ON al.id_user = u.id
        LEFT JOIN clubs c ON al.id_club = c.id
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $activities = [];
}

// 5. Liste catégories pour la sidebar
try {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(cl.id) as club_count
        FROM categories c
        LEFT JOIN clubs cl ON c.id = cl.id_category AND cl.status = 'actif'
        GROUP BY c.id
        ORDER BY c.name
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// 6. Top clubs par participation
try {
    $stmt = $pdo->query("
        SELECT cs.*, c.name, c.logo
        FROM club_stats cs
        JOIN clubs c ON cs.id_club = c.id
        WHERE c.status = 'actif'
        ORDER BY cs.total_participants DESC
        LIMIT 5
    ");
    $topClubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $topClubs = [];
}

// 7. Gestion des actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valider/Refuser un club
    if (isset($_POST['action']) && isset($_POST['club_id'])) {
        $clubId = (int)$_POST['club_id'];
        $action = $_POST['action'];
        $reason = isset($_POST['reason']) ? $_POST['reason'] : '';

        try {
            if ($action === 'accept') {
                $stmt = $pdo->prepare("UPDATE clubs SET status = 'actif' WHERE id = ?");
                $stmt->execute([$clubId]);

                // Log
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, 'validate', 'club', ?, 'A validé le club')");
                $stmt->execute([$_SESSION['user_id'], $clubId, $clubId]);

                // Notification
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES ((SELECT id_owner FROM clubs WHERE id = ?), 'club_accepted', 'Club accepté', 'Votre demande de club a été acceptée!', ?, 'club')");
                $stmt->execute([$clubId, $clubId]);

                $_SESSION['success'] = "Club accepté avec succès!";
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE clubs SET status = 'refuse', rejection_reason = ? WHERE id = ?");
                $stmt->execute([$reason, $clubId]);

                // Notification
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, related_id, related_type) VALUES ((SELECT id_owner FROM clubs WHERE id = ?), 'club_rejected', 'Club refusé', ?, ?, 'club')");
                $stmt->execute([$clubId, $reason ?: 'Votre demande de club a été refusée.', $clubId]);

                $_SESSION['success'] = "Club refusé.";
            }

            header("Location: dashboard.php");
            exit;
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }

    // Marquer notification comme lue
    if (isset($_POST['mark_read'])) {
        $notifId = (int)$_POST['mark_read'];
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ?");
            $stmt->execute([$notifId]);
        } catch (PDOException $e) {}
    }
}

// Récupérer messages flash
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Dashboard Admin</title>

    <!-- Feuille de styles principale -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Libraries -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    <nav class="glass sticky top-0 z-50 border-b border-slate-100 px-6 py-3 flex justify-between items-center animate__animated animate__fadeInDown">
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-2">
                <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 text-white"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-indigo-600">CLUB CONNECT</h1>
            </div>
            <div class="hidden md:flex gap-5 text-sm font-medium text-slate-500">
                <a href="dashboard.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1 flex items-center gap-1">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Vue d'ensemble
                </a>
                <a href="categories.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="folder" class="w-4 h-4"></i> Catégories
                </a>
                <a href="clubs.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="users" class="w-4 h-4"></i> Clubs
                </a>
                <a href="events.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Événements
                </a>
                <a href="requests.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="inbox" class="w-4 h-4"></i> Demandes
                    <?php if ($stats['clubs_en_attente'] > 0): ?>
                        <span class="bg-rose-500 text-white text-xs px-1.5 py-0.5 rounded-full"><?= $stats['clubs_en_attente'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="activity_logs.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="activity" class="w-4 h-4"></i> Activités
                </a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <!-- Notifications -->
            <div class="relative" id="notif-container">
                <button onclick="toggleNotifications()" class="relative p-2 hover:bg-slate-100 rounded-xl transition <?php if($stats['notifications'] > 0) echo 'pulse-notif'; ?>">
                    <i data-lucide="bell" class="w-5 h-5 text-slate-400"></i>
                    <?php if ($stats['notifications'] > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] rounded-full px-1.5 py-0.5 font-bold"><?= $stats['notifications'] ?></span>
                    <?php endif; ?>
                </button>
                <div id="notif-dropdown" class="hidden absolute right-0 top-12 w-80 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden fade-in">
                    <div class="p-4 border-b border-slate-100 bg-slate-50">
                        <h3 class="font-bold text-slate-700">Notifications</h3>
                    </div>
                    <div class="max-h-80 overflow-y-auto">
                        <?php
                        $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5");
                        $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($notifs as $notif): ?>
                            <div class="p-4 border-b border-slate-50 hover:bg-slate-50 transition">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center <?= $notif['is_read'] ? 'bg-slate-100' : 'bg-indigo-100' ?>">
                                        <i class="<?= $notif['is_read'] ? 'fa-check' : 'fa-bell' ?> fa text-xs <?= $notif['is_read'] ? 'text-slate-400' : 'text-indigo-600' ?>"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm font-semibold <?= $notif['is_read'] ? 'text-slate-500' : 'text-slate-800' ?>"><?= htmlspecialchars($notif['title']) ?></p>
                                        <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($notif['message']) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($notifs)): ?>
                            <div class="p-8 text-center text-slate-400">
                                <i class="fa fa-bell-slash text-2xl mb-2"></i>
                                <p class="text-sm">Aucune notification</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Profil -->
            <div class="flex items-center gap-2 border-l pl-4">
                <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-700 font-bold text-xs">
                    <?= strtoupper(substr($_SESSION['username'], 0, 2)) ?>
                </div>
                <span class="text-sm font-semibold hidden md:inline"><?= htmlspecialchars($_SESSION['username']) ?></span>
                <a href="logout.php" class="ml-2 p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-500 rounded-lg transition" title="Déconnexion">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Messages -->
    <?php if ($success): ?>
        <div class="max-w-[1600px] mx-auto px-6 pt-6">
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2 fade-in">
                <i class="fa fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="max-w-[1600px] mx-auto px-6 pt-6">
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2 fade-in">
                <i class="fa fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        </div>
    <?php endif; ?>

    <main class="p-6 max-w-[1600px] mx-auto">

        <!-- En-tête -->
        <div class="mb-6 fade-in">
            <h2 class="text-2xl font-bold text-slate-800">Tableau de Bord</h2>
            <p class="text-slate-500">Vue d'ensemble de la plateforme Club Connect</p>
        </div>

        <!-- Cartes Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4 mb-6">
            <!-- Clubs Actifs -->
            <div class="p-5 bg-gradient-to-br from-emerald-400 to-teal-500 text-white rounded-2xl shadow-lg shadow-emerald-100 card-hover fade-in">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-emerald-100 text-xs font-medium">Clubs Actifs</p>
                        <h3 class="text-3xl font-bold mt-1 counter"><?= $stats['clubs_actifs'] ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>

            <!-- Utilisateurs -->
            <div class="p-5 bg-gradient-to-br from-purple-400 to-indigo-500 text-white rounded-2xl shadow-lg shadow-purple-100 card-hover fade-in" style="animation-delay: 0.1s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-xs font-medium">Utilisateurs</p>
                        <h3 class="text-3xl font-bold mt-1 counter"><?= $stats['utilisateurs'] ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="users" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>

            <!-- Catégories -->
            <div class="p-5 bg-gradient-to-br from-amber-400 to-orange-500 text-white rounded-2xl shadow-lg shadow-amber-100 card-hover fade-in" style="animation-delay: 0.2s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-amber-100 text-xs font-medium">Catégories</p>
                        <h3 class="text-3xl font-bold mt-1 counter"><?= $stats['categories'] ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="folders" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>

            <!-- Événements -->
            <div class="p-5 bg-gradient-to-br from-rose-400 to-pink-500 text-white rounded-2xl shadow-lg shadow-rose-100 card-hover fade-in" style="animation-delay: 0.3s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-rose-100 text-xs font-medium">Événements</p>
                        <h3 class="text-3xl font-bold mt-1 counter"><?= $stats['evenements'] ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="calendar" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>

            <!-- Participants -->
            <div class="p-5 bg-gradient-to-br from-cyan-400 to-blue-500 text-white rounded-2xl shadow-lg shadow-cyan-100 card-hover fade-in" style="animation-delay: 0.4s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-cyan-100 text-xs font-medium">Participants</p>
                        <h3 class="text-3xl font-bold mt-1 counter"><?= $stats['participants'] ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="user-check" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="p-5 bg-white text-slate-600 rounded-2xl border border-slate-200 shadow-sm card-hover fade-in" style="animation-delay: 0.5s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-xs font-medium">En Attente</p>
                        <h3 class="text-3xl font-bold mt-1 counter <?= $stats['clubs_en_attente'] > 0 ? 'text-rose-500' : 'text-emerald-500' ?>"><?= $stats['clubs_en_attente'] ?></h3>
                    </div>
                    <div class="w-12 h-12 bg-slate-100 rounded-xl flex items-center justify-center">
                        <i data-lucide="inbox" class="w-6 h-6"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Principale -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">

            <!-- Graphique Activité -->
            <div class="xl:col-span-2 bg-white p-6 rounded-3xl shadow-sm border border-slate-100 fade-in">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-lg font-bold">Activité du Site</h2>
                        <p class="text-xs text-slate-400">Visites sur les 7 derniers jours</p>
                    </div>
                    <div class="bg-slate-100 p-1 rounded-xl flex gap-1">
                        <button onclick="updateChart('visites')" id="btn-visites" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-white shadow-sm text-indigo-600 transition">Pages Vues</button>
                        <button onclick="updateChart('visiteurs')" id="btn-visiteurs" class="text-xs font-bold px-3 py-1.5 rounded-lg text-slate-500 hover:bg-white transition">Visiteurs</button>
                    </div>
                </div>
                <div class="h-[250px]">
                    <canvas id="activityChart"></canvas>
                </div>
                <div class="grid grid-cols-3 gap-4 mt-6">
                    <div class="text-center p-3 bg-slate-50 rounded-xl">
                        <p class="text-2xl font-bold text-slate-700"><?= array_sum($chartViews) ?></p>
                        <p class="text-xs text-slate-400">Pages Vues Total</p>
                    </div>
                    <div class="text-center p-3 bg-slate-50 rounded-xl">
                        <p class="text-2xl font-bold text-slate-700"><?= array_sum($chartVisitors) ?></p>
                        <p class="text-xs text-slate-400">Visiteurs Uniques</p>
                    </div>
                    <div class="text-center p-3 bg-slate-50 rounded-xl">
                        <p class="text-2xl font-bold text-emerald-500"><?= round(array_sum($chartViews)/7) ?></p>
                        <p class="text-xs text-slate-400">Moyenne/Jour</p>
                    </div>
                </div>
            </div>

            <!-- Top Clubs -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 fade-in">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold">Top Clubs</h2>
                    <a href="clubs.php" class="text-xs font-bold text-indigo-600 hover:text-indigo-700">Voir tout</a>
                </div>
                <div class="space-y-4">
                    <?php foreach ($topClubs as $index => $club): ?>
                        <div class="flex items-center gap-4 p-3 rounded-xl hover:bg-slate-50 transition">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-sm">
                                <?= $index + 1 ?>
                            </div>
                            <div class="flex-1">
                                <p class="font-bold text-slate-700"><?= htmlspecialchars($club['name']) ?></p>
                                <p class="text-xs text-slate-400"><?= $club['total_participants'] ?> participants</p>
                            </div>
                            <div class="flex items-center gap-1 text-amber-500">
                                <i class="fa fa-star text-xs"></i>
                                <span class="text-sm font-bold"><?= number_format($club['avg_rating'], 1) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($topClubs)): ?>
                        <div class="text-center py-8 text-slate-400">
                            <i class="fa fa-trophy text-3xl mb-2"></i>
                            <p class="text-sm">Aucun club actif</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Section Secondaire -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Demandes en Attente -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 fade-in">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-lg font-bold">Demandes Club</h2>
                        <p class="text-xs text-slate-400">En attente de validation</p>
                    </div>
                    <a href="requests.php" class="text-xs font-bold text-indigo-600 hover:text-indigo-700">Gérer</a>
                </div>

                <?php if (!empty($pendingClubs)): ?>
                    <div class="space-y-4">
                        <?php foreach ($pendingClubs as $club): ?>
                            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                                <div class="flex items-center gap-4 mb-4">
                                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center text-indigo-600 font-bold text-lg">
                                        <?= strtoupper(substr($club['name'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="font-bold text-slate-700"><?= htmlspecialchars($club['name']) ?></h4>
                                        <p class="text-xs text-slate-400">
                                            Par <?= htmlspecialchars($club['owner_name']) ?> • <?= htmlspecialchars($club['category_name']) ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" class="flex-1">
                                        <input type="hidden" name="club_id" value="<?= $club['id'] ?>">
                                        <input type="hidden" name="action" value="accept">
                                        <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white py-2 rounded-xl text-sm font-semibold transition flex items-center justify-center gap-2">
                                            <i class="fa fa-check"></i> Accepter
                                        </button>
                                    </form>
                                    <form method="POST" class="flex-1">
                                        <input type="hidden" name="club_id" value="<?= $club['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" onclick="return confirm('Voulez-vous vraiment refuser cette demande?')" class="w-full bg-white border border-rose-200 text-rose-500 hover:bg-rose-50 py-2 rounded-xl text-sm font-semibold transition flex items-center justify-center gap-2">
                                            <i class="fa fa-times"></i> Refuser
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-slate-400">
                        <i class="fa fa-check-circle text-4xl text-emerald-400 mb-3"></i>
                        <p class="text-sm">Aucune demande en attente</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Activités Récentes -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 fade-in">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-lg font-bold">Activités Récentes</h2>
                        <p class="text-xs text-slate-400">Actions des organisateurs</p>
                    </div>
                    <a href="activity_logs.php" class="text-xs font-bold text-indigo-600 hover:text-indigo-700">Historique</a>
                </div>

                <div class="space-y-3 max-h-[350px] overflow-y-auto pr-2 custom-scrollbar">
                    <?php foreach ($activities as $activity): ?>
                        <div class="flex items-start gap-3 p-3 rounded-xl hover:bg-slate-50 transition">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0
                                <?= $activity['action_type'] === 'create' ? 'bg-emerald-100 text-emerald-600' :
                                   ($activity['action_type'] === 'update' ? 'bg-amber-100 text-amber-600' :
                                   ($activity['action_type'] === 'delete' ? 'bg-rose-100 text-rose-600' : 'bg-indigo-100 text-indigo-600')) ?>">
                                <?php if ($activity['action_type'] === 'create'): ?>
                                    <i class="fa fa-plus text-sm"></i>
                                <?php elseif ($activity['action_type'] === 'update'): ?>
                                    <i class="fa fa-edit text-sm"></i>
                                <?php elseif ($activity['action_type'] === 'delete'): ?>
                                    <i class="fa fa-trash text-sm"></i>
                                <?php else: ?>
                                    <i class="fa fa-check text-sm"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-600">
                                    <span class="font-bold"><?= htmlspecialchars($activity['username']) ?></span>
                                    <?= htmlspecialchars($activity['description']) ?>
                                </p>
                                <p class="text-xs text-slate-400 mt-1">
                                    <?= htmlspecialchars($activity['club_name'] ?: 'Système') ?> • <?= timeAgo($activity['created_at']) ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($activities)): ?>
                        <div class="text-center py-8 text-slate-400">
                            <i class="fa fa-history text-3xl mb-2"></i>
                            <p class="text-sm">Aucune activité récente</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Catégories -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 fade-in">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold">Catégories</h2>
                    <a href="categories.php" class="text-xs font-bold text-indigo-600 hover:text-indigo-700">Gérer</a>
                </div>

                <div class="space-y-3">
                    <?php foreach ($categories as $cat): ?>
                        <div class="group flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 transition">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center">
                                    <i class="fa <?= htmlspecialchars($cat['icon']) ?>"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-700 text-sm"><?= htmlspecialchars($cat['name']) ?></h4>
                                    <p class="text-xs text-slate-400"><?= $cat['club_count'] ?> clubs</p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Statistiques Détaillées -->
        <div class="mt-6 bg-white p-6 rounded-3xl shadow-sm border border-slate-100 fade-in">
            <h2 class="text-lg font-bold mb-6">Vue d'Ensemble des Événements</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="p-4 bg-gradient-to-br from-indigo-50 to-indigo-100 rounded-2xl text-center">
                    <p class="text-3xl font-bold text-indigo-600"><?= $stats['evenements_recents'] ?></p>
                    <p class="text-sm text-indigo-500 mt-1">Événements à Venir</p>
                </div>
                <div class="p-4 bg-gradient-to-br from-slate-50 to-slate-100 rounded-2xl text-center">
                    <p class="text-3xl font-bold text-slate-600"><?= $stats['evenements_passés'] ?></p>
                    <p class="text-sm text-slate-500 mt-1">Événements Passés</p>
                </div>
                <div class="p-4 bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-2xl text-center">
                    <p class="text-3xl font-bold text-emerald-600"><?= $stats['clubs_actifs'] ?></p>
                    <p class="text-sm text-emerald-500 mt-1">Clubs Actifs</p>
                </div>
                <div class="p-4 bg-gradient-to-br from-rose-50 to-rose-100 rounded-2xl text-center">
                    <p class="text-3xl font-bold text-rose-600"><?= $stats['clubs_desactives'] ?></p>
                    <p class="text-sm text-rose-500 mt-1">Clubs Désactivés</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="mt-8 py-6 text-center text-slate-400 text-sm border-t border-slate-100">
        <p>&copy; 2026 Club Connect - Administration</p>
    </footer>

    <script>
        // Initialisation des icônes
        lucide.createIcons();

        // Animation des compteurs
        document.querySelectorAll('.counter').forEach(counter => {
            const target = parseInt(counter.innerText);
            if (isNaN(target)) return;
            let count = 0;
            const duration = 1000;
            const increment = target / (duration / 30);

            const updateCount = () => {
                if (count < target) {
                    count += increment;
                    counter.innerText = Math.ceil(count);
                    setTimeout(updateCount, 30);
                } else {
                    counter.innerText = target;
                }
            };
            updateCount();
        });

        // Graphique Chart.js
        const ctx = document.getElementById('activityChart').getContext('2d');

        const gradientVisites = ctx.createLinearGradient(0, 0, 0, 250);
        gradientVisites.addColorStop(0, 'rgba(67, 97, 238, 0.3)');
        gradientVisites.addColorStop(1, 'rgba(67, 97, 238, 0)');

        const gradientVisiteurs = ctx.createLinearGradient(0, 0, 0, 250);
        gradientVisiteurs.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
        gradientVisiteurs.addColorStop(1, 'rgba(16, 185, 129, 0)');

        const chartData = {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Pages Vues',
                data: <?= json_encode($chartViews) ?>,
                borderColor: '#4361ee',
                backgroundColor: gradientVisites,
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#4361ee',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        };

        const chart = new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8' }
                    },
                    y: {
                        grid: { color: '#f1f5f9' },
                        ticks: { color: '#94a3b8' }
                    }
                }
            }
        });

        function updateChart(type) {
            const btnV = document.getElementById('btn-visites');
            const btnE = document.getElementById('btn-visiteurs');

            if (type === 'visiteurs') {
                chart.data.datasets[0].data = <?= json_encode($chartVisitors) ?>;
                chart.data.datasets[0].borderColor = '#10b981';
                chart.data.datasets[0].backgroundColor = gradientVisiteurs;
                chart.data.datasets[0].pointBackgroundColor = '#10b981';
                btnE.classList.add('bg-white', 'shadow-sm', 'text-indigo-600');
                btnV.classList.remove('bg-white', 'shadow-sm', 'text-indigo-600');
            } else {
                chart.data.datasets[0].data = <?= json_encode($chartViews) ?>;
                chart.data.datasets[0].borderColor = '#4361ee';
                chart.data.datasets[0].backgroundColor = gradientVisites;
                chart.data.datasets[0].pointBackgroundColor = '#4361ee';
                btnV.classList.add('bg-white', 'shadow-sm', 'text-indigo-600');
                btnE.classList.remove('bg-white', 'shadow-sm', 'text-indigo-600');
            }
            chart.update();
        }

        // Toggle Notifications
        function toggleNotifications() {
            const dropdown = document.getElementById('notif-dropdown');
            dropdown.classList.toggle('hidden');
        }

        // Fermer dropdown quand on clique ailleurs
        document.addEventListener('click', function(e) {
            const container = document.getElementById('notif-container');
            if (!container.contains(e.target)) {
                document.getElementById('notif-dropdown').classList.add('hidden');
            }
        });

        // Animation GSAP
        gsap.from('.fade-in', {
            opacity: 0,
            y: 20,
            stagger: 0.1,
            duration: 0.5,
            ease: 'power2.out'
        });
// Masquer le loader après chargement
        window.addEventListener('load', () => {
            const loader = document.getElementById('loader');
            loader.style.opacity = '0';
            setTimeout(() => loader.style.visibility = 'hidden', 500);
        });

    </script>

</body>
</html>

<?php
// Fonction helper pour afficher le temps relatif
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) return "il y a $diff sec";
    if ($diff < 3600) return "il y a " . floor($diff / 60) . " min";
    if ($diff < 86400) return "il y a " . floor($diff / 3600) . " h";
    if ($diff < 604800) return "il y a " . floor($diff / 86400) . " j";
    return date('d/m/Y', $timestamp);
}
?>
