<?php
/**
 * CLUB CONNECT - Gestion des Événements (Admin)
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

// --- FILTRES ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$clubFilter = isset($_GET['club']) ? (int)$_GET['club'] : 0;

$whereClause = [];
if ($filter === 'recent') $whereClause[] = "e.status = 'recent'";
if ($filter === 'past') $whereClause[] = "e.status = 'past'";
if ($clubFilter > 0) $whereClause[] = "e.id_club = $clubFilter";

$whereSQL = !empty($whereClause) ? 'WHERE ' . implode(' AND ', $whereClause) : '';

// --- RÉCUPÉRATION DES DONNÉES ---
try {
    $stmt = $pdo->query("SELECT * FROM clubs WHERE status = 'actif' ORDER BY name");
    $clubs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $clubs = [];
}

try {
    $query = "
        SELECT e.*,
               c.name as club_name,
               c.logo as club_logo,
               COUNT(DISTINCT r.id) as participant_count,
               AVG(rv.rating) as avg_rating,
               COUNT(DISTINCT rv.id) as review_count
        FROM events e
        LEFT JOIN clubs c ON e.id_club = c.id
        LEFT JOIN reservations r ON e.id = r.id_event AND r.status = 'confirmed'
        LEFT JOIN reviews rv ON e.id = rv.id_event
        $whereSQL
        GROUP BY e.id
        ORDER BY e.event_date DESC
    ";
    $stmt = $pdo->query($query);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $events = [];
    $error = "Erreur: " . $e->getMessage();
}

// Statistiques
try {
    $stats = [
        'total' => 0,
        'recent' => 0,
        'past' => 0
    ];

    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM events GROUP BY status");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stats['total'] += $row['count'];
        if ($row['status'] === 'recent') $stats['recent'] = $row['count'];
        if ($row['status'] === 'past') $stats['past'] = $row['count'];
    }

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'confirmed'");
    $stats['participants'] = $stmt->fetchColumn();
} catch (PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Événements</title>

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
                <a href="clubs.php" class="hover:text-indigo-600 transition">Clubs</a>
                <a href="events.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1">Événements</a>
                <a href="requests.php" class="hover:text-indigo-600 transition">Demandes</a>
                <a href="activity_logs.php" class="hover:text-indigo-600 transition">Activités</a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <a href="../logout.php" class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-500 rounded-lg transition">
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
            <h2 class="text-2xl font-bold text-slate-800">Gestion des Événements</h2>
            <p class="text-slate-500">Vue d'ensemble de tous les événements</p>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 fade-in">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-indigo-600"><?= $stats['total'] ?></p>
                <p class="text-sm text-slate-500">Total Événements</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-emerald-600"><?= $stats['recent'] ?></p>
                <p class="text-sm text-slate-500">À Venir</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-slate-600"><?= $stats['past'] ?></p>
                <p class="text-sm text-slate-500">Passés</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-amber-600"><?= $stats['participants'] ?></p>
                <p class="text-sm text-slate-500">Participants</p>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm mb-6 fade-in">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Statut</label>
                    <select name="filter" class="px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tous</option>
                        <option value="recent" <?= $filter === 'recent' ? 'selected' : '' ?>>À venir</option>
                        <option value="past" <?= $filter === 'past' ? 'selected' : '' ?>>Passés</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Club</label>
                    <select name="club" class="px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="0">Tous les clubs</option>
                        <?php foreach ($clubs as $club): ?>
                            <option value="<?= $club['id'] ?>" <?= $clubFilter === $club['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($club['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition font-semibold">
                    Filtrer
                </button>
                <a href="events.php" class="px-4 py-2 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                    Réinitialiser
                </a>
            </form>
        </div>

        <!-- Liste des événements -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 fade-in">
            <?php foreach ($events as $event): ?>
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden hover:shadow-md transition">
                    <!-- Header -->
                    <div class="p-5 border-b border-slate-100">
                        <div class="flex items-start justify-between mb-3">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $event['status'] === 'recent' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                                <?= $event['status'] === 'recent' ? 'À venir' : 'Passé' ?>
                            </span>
                            <?php if ($event['avg_rating']): ?>
                                <div class="flex items-center gap-1 text-amber-500">
                                    <i class="fa fa-star text-xs"></i>
                                    <span class="font-bold text-sm"><?= number_format($event['avg_rating'], 1) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <h3 class="font-bold text-lg text-slate-800 mb-1"><?= htmlspecialchars($event['title']) ?></h3>
                        <p class="text-sm text-slate-500 line-clamp-2"><?= htmlspecialchars($event['description']) ?></p>
                    </div>

                    <!-- Info -->
                    <div class="p-5 space-y-3">
                        <!-- Club -->
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold overflow-hidden">
                                <?php if ($event['club_logo']): ?>
                                    <img src="<?= htmlspecialchars($event['club_logo']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <?= strtoupper(substr($event['club_name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <span class="text-sm text-slate-600"><?= htmlspecialchars($event['club_name']) ?></span>
                        </div>

                        <!-- Date -->
                        <div class="flex items-center gap-3 text-slate-500">
                            <i class="fa fa-calendar w-4"></i>
                            <span class="text-sm"><?= date('d/m/Y à H:i', strtotime($event['event_date'])) ?></span>
                        </div>

                        <!-- Lieu -->
                        <?php if ($event['location']): ?>
                            <div class="flex items-center gap-3 text-slate-500">
                                <i class="fa fa-map-marker-alt w-4"></i>
                                <span class="text-sm"><?= htmlspecialchars($event['location']) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Stats -->
                        <div class="flex items-center gap-4 pt-3 border-t border-slate-100">
                            <div class="text-center flex-1">
                                <p class="text-xl font-bold text-indigo-600"><?= $event['participant_count'] ?></p>
                                <p class="text-xs text-slate-400">Participants</p>
                            </div>
                            <div class="text-center flex-1 border-l border-slate-100">
                                <p class="text-xl font-bold text-slate-600"><?= $event['capacity'] ?: '-' ?></p>
                                <p class="text-xs text-slate-400">Capacité</p>
                            </div>
                            <div class="text-center flex-1 border-l border-slate-100">
                                <p class="text-xl font-bold text-amber-600"><?= $event['review_count'] ?: '-' ?></p>
                                <p class="text-xs text-slate-400">Avis</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($events)): ?>
                <div class="col-span-full bg-white rounded-2xl border border-slate-100 shadow-sm p-12 text-center text-slate-400">
                    <i class="fa fa-calendar-times text-4xl mb-3"></i>
                    <p>Aucun événement trouvé</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
