<?php
/**
 * CLUB CONNECT - Gestion des Demandes (Admin)
 */

session_start();
require "config.php";

// Vérification admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';

// --- GESTION DES ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['club_id'])) {
        $clubId = (int)$_POST['club_id'];
        $action = $_POST['action'];
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

        try {
            if ($action === 'accept') {
                $stmt = $pdo->prepare("UPDATE clubs SET status = 'actif' WHERE id = ?");
                $stmt->execute([$clubId]);

                // Log
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, 'validate', 'club', ?, 'A validé le club')");
                $stmt->execute([$_SESSION['user_id'], $clubId, $clubId]);

                // Notification
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, related_id, related_type)
                    SELECT id_owner, 'club_accepted', 'Club accepté', 'Votre demande de club a été acceptée! Vous pouvez maintenant le gérer.', ?, 'club'
                    FROM clubs WHERE id = ?
                ");
                $stmt->execute([$clubId, $clubId]);

                $success = "Club accepté avec succès! L'organisateur a été notifié.";
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE clubs SET status = 'refuse', rejection_reason = ? WHERE id = ?");
                $stmt->execute([$reason, $clubId]);

                // Notification
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, related_id, related_type)
                    SELECT id_owner, 'club_rejected', 'Club refusé', CONCAT('Votre demande a été refusée. ', ?), ?, 'club'
                    FROM clubs WHERE id = ?
                ");
                $stmt->execute([$reason ?: 'Raison non spécifiée.', $clubId, $clubId]);

                $success = "Club refusé.";
            }

            header("Location: requests.php");
            exit;
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// --- FILTRES ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$whereClause = '';

switch ($filter) {
    case 'pending':
        $whereClause = " WHERE c.status = 'en_attente'";
        break;
    case 'accepted':
        $whereClause = " WHERE c.status = 'accepte'";
        break;
    case 'rejected':
        $whereClause = " WHERE c.status = 'refuse'";
        break;
}

// --- RÉCUPÉRATION DES DEMANDES ---
try {
    $query = "
        SELECT c.*,
               u.username as owner_name,
               u.email as owner_email,
               cat.name as category_name
        FROM clubs c
        LEFT JOIN users u ON c.id_owner = u.id
        LEFT JOIN categories cat ON c.id_category = cat.id
        $whereClause
        ORDER BY c.created_at DESC
    ";
    $stmt = $pdo->query($query);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $requests = [];
    $error = "Erreur: " . $e->getMessage();
}

// Statistiques
try {
    $stats = [
        'pending' => 0,
        'accepted' => 0,
        'rejected' => 0
    ];

    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM clubs WHERE status IN ('en_attente', 'accepte', 'refuse') GROUP BY status");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['status'] === 'en_attente') $stats['pending'] = $row['count'];
        if ($row['status'] === 'accepte') $stats['accepted'] = $row['count'];
        if ($row['status'] === 'refuse') $stats['rejected'] = $row['count'];
    }
} catch (PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Demandes</title>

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
                <a href="events.php"class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Événements
                </a>
                <a href="requests.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1 flex items-center gap-1">
                    <i data-lucide="inbox" class="w-4 h-4"></i> Demandes</a>
                <a href="activity_logs.php" class="hover:text-indigo-600 transition flex items-center gap-1">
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
            <h2 class="text-2xl font-bold text-slate-800">Gestion des Demandes</h2>
            <p class="text-slate-500">Validation des inscriptions de clubs</p>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-3 gap-4 mb-6 fade-in">
            <a href="?filter=pending" class="bg-white p-4 rounded-2xl border shadow-sm hover:border-amber-200 transition <?= $filter === 'pending' ? 'border-amber-500' : '' ?>">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                        <i class="fa fa-clock text-xl"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-amber-600"><?= $stats['pending'] ?></p>
                        <p class="text-sm text-slate-500">En Attente</p>
                    </div>
                </div>
            </a>
            <a href="?filter=accepted" class="bg-white p-4 rounded-2xl border shadow-sm hover:border-emerald-200 transition <?= $filter === 'accepted' ? 'border-emerald-500' : '' ?>">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i class="fa fa-check-circle text-xl"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-emerald-600"><?= $stats['accepted'] ?></p>
                        <p class="text-sm text-slate-500">Acceptées</p>
                    </div>
                </div>
            </a>
            <a href="?filter=rejected" class="bg-white p-4 rounded-2xl border shadow-sm hover:border-rose-200 transition <?= $filter === 'rejected' ? 'border-rose-500' : '' ?>">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center">
                        <i class="fa fa-times-circle text-xl"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-rose-600"><?= $stats['rejected'] ?></p>
                        <p class="text-sm text-slate-500">Refusées</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Liste des demandes -->
        <div class="space-y-4 fade-in">
            <?php foreach ($requests as $req): ?>
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <div class="p-6">
                        <div class="flex items-start gap-6">
                            <!-- Logo/Icon -->
                            <div class="w-20 h-20 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-3xl font-bold shrink-0 overflow-hidden">
                                <?php if ($req['logo']): ?>
                                    <img src="<?= htmlspecialchars($req['logo']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <?= strtoupper(substr($req['name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>

                            <!-- Info -->
                            <div class="flex-1">
                                <div class="flex items-start justify-between mb-3">
                                    <div>
                                        <h3 class="text-xl font-bold text-slate-800"><?= htmlspecialchars($req['name']) ?></h3>
                                        <p class="text-sm text-slate-500">
                                            <span class="inline-flex items-center gap-1">
                                                <i class="fa fa-tag"></i>
                                                <?= htmlspecialchars($req['category_name'] ?: 'Non classé') ?>
                                            </span>
                                        </p>
                                    </div>
                                    <?php
                                    $statusConfig = [
                                        'en_attente' => ['class' => 'bg-amber-100 text-amber-700', 'label' => 'En Attente'],
                                        'accepte' => ['class' => 'bg-emerald-100 text-emerald-700', 'label' => 'Accepté'],
                                        'refuse' => ['class' => 'bg-rose-100 text-rose-700', 'label' => 'Refusé']
                                    ];
                                    $config = $statusConfig[$req['status']] ?? $statusConfig['en_attente'];
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $config['class'] ?>">
                                        <?= $config['label'] ?>
                                    </span>
                                </div>

                                <p class="text-slate-600 mb-4"><?= htmlspecialchars($req['description']) ?></p>

                                <div class="flex flex-wrap gap-4 text-sm text-slate-500 mb-4">
                                    <span class="inline-flex items-center gap-1">
                                        <i class="fa fa-user"></i>
                                        Organisateur: <strong class="text-slate-700"><?= htmlspecialchars($req['owner_name']) ?></strong>
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <i class="fa fa-envelope"></i>
                                        <?= htmlspecialchars($req['owner_email']) ?>
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <i class="fa fa-calendar"></i>
                                        Demande: <?= date('d/m/Y', strtotime($req['created_at'])) ?>
                                    </span>
                                </div>

                                <?php if ($req['status'] === 'refuse' && $req['rejection_reason']): ?>
                                    <div class="bg-rose-50 border border-rose-200 rounded-xl p-3 mb-4">
                                        <p class="text-sm text-rose-700">
                                            <i class="fa fa-info-circle mr-1"></i>
                                            <strong>Raison du refus:</strong> <?= htmlspecialchars($req['rejection_reason']) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>

                                <!-- Actions -->
                                <?php if ($req['status'] === 'en_attente'): ?>
                                    <div class="flex flex-wrap gap-3">
                                        <form method="POST" class="inline-flex-1">
                                            <input type="hidden" name="action" value="accept">
                                            <input type="hidden" name="club_id" value="<?= $req['id'] ?>">
                                            <button type="submit" class="w-full sm:w-auto px-6 py-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl font-semibold transition flex items-center justify-center gap-2">
                                                <i class="fa fa-check"></i> Accepter
                                            </button>
                                        </form>
                                        <button onclick="openRejectModal(<?= $req['id'] ?>, '<?= htmlspecialchars(addslashes($req['name'])) ?>')"
                                                class="w-full sm:w-auto px-6 py-3 bg-white border border-rose-200 hover:bg-rose-50 text-rose-600 rounded-xl font-semibold transition flex items-center justify-center gap-2">
                                            <i class="fa fa-times"></i> Refuser
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($requests)): ?>
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-12 text-center text-slate-400">
                    <i class="fa fa-inbox text-4xl mb-3"></i>
                    <p class="text-lg">Aucune demande <?= $filter === 'pending' ? 'en attente' : ($filter === 'accepted' ? 'acceptée' : 'refusée') ?></p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Rejet -->
    <div id="rejectModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-3xl p-6 w-full max-w-md mx-4 fade-in">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-rose-600">Refuser la demande</h3>
                <button onclick="closeModal('rejectModal')" class="p-2 hover:bg-slate-100 rounded-lg">
                    <i class="fa fa-times text-slate-400"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="club_id" id="rejectClubId" value="">
                <p class="text-slate-600 mb-4">
                    Vous êtes sur le point de refuser la demande du club <strong id="rejectClubName"></strong>.
                </p>
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Motif du refus (optionnel)</label>
                    <textarea name="reason" rows="3" class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500" placeholder="Expliquez la raison du refus..."></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('rejectModal')" class="flex-1 px-4 py-3 border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-rose-500 text-white rounded-xl hover:bg-rose-600 transition font-semibold">
                        Confirmer le refus
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

// Masquer le loader après chargement
        window.addEventListener('load', () => {
            const loader = document.getElementById('loader');
            loader.style.opacity = '0';
            setTimeout(() => loader.style.visibility = 'hidden', 500);
        });

        function openRejectModal(id, name) {
            document.getElementById('rejectClubId').value = id;
            document.getElementById('rejectClubName').textContent = name;
            document.getElementById('rejectModal').classList.remove('hidden');
        }

        function closeModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        document.getElementById('rejectModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('rejectModal')) {
                closeModal('rejectModal');
            }
        });
    </script>
</body>
</html>
