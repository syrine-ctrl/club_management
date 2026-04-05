<?php
/**
 * CLUB CONNECT - Détails du Club (Admin)
 */

session_start();
require "config.php";

// Vérification admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if (!$id) {
    header("Location: clubs.php");
    exit;
}

$error = '';
$success = '';

// --- GESTION DES ACTIONS (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Supprimer un événement
    if (isset($_POST['delete_event'])) {
        $event_id = (int) $_POST['event_id'];
        try {
            // Récupérer le titre
            $stmt = $pdo->prepare("SELECT title FROM events WHERE id = ?");
            $stmt->execute([$event_id]);
            $evtTitle = $stmt->fetchColumn();

            $stmt = $pdo->prepare("DELETE FROM events WHERE id = ? AND id_club = ?");
            $stmt->execute([$event_id, $id]);

            // Log
            if ($evtTitle) {
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, 'delete', 'event', ?, 'A supprimé l\'événement \"$evtTitle\"')");
                $stmt->execute([$_SESSION['user_id'], $id, $event_id]);
            }

            $success = "Événement supprimé avec succès.";
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression : " . $e->getMessage();
        }
    }

    // 2. Modifier un événement
    if (isset($_POST['action']) && $_POST['action'] === 'edit_event') {
        $event_id = (int) $_POST['event_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $event_date = $_POST['event_date'];
        $location = trim($_POST['location']);
        $capacity = (int) $_POST['capacity'];

        try {
            $stmt = $pdo->prepare("UPDATE events SET title=?, description=?, event_date=?, location=?, capacity=? WHERE id=? AND id_club=?");
            $stmt->execute([$title, $description, $event_date, $location, $capacity, $event_id, $id]);

            // Log
            $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, 'update', 'event', ?, 'A modifié l\'événement \"$title\"')");
            $stmt->execute([$_SESSION['user_id'], $id, $event_id]);

            $success = "Événement modifié avec succès.";
        } catch (PDOException $e) {
            $error = "Erreur de modification : " . $e->getMessage();
        }
    }

    // 3. Ajouter une photo à un événement
    if (isset($_POST['action']) && $_POST['action'] === 'add_event_photo') {
        $event_id = (int) $_POST['event_id'];
        if (!empty($_FILES['photo']['name'])) {
            $uploadDir = __DIR__ . '/uploads/events/' . $event_id . '/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $file = $_FILES['photo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            if (in_array($file['type'], $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = uniqid('act_', true) . '.' . $ext;
                $dest = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $dbPath = 'uploads/events/' . $event_id . '/' . $filename;
                    $stmt = $pdo->prepare("INSERT INTO event_images (id_event, image_path) VALUES (?, ?)");
                    $stmt->execute([$event_id, $dbPath]);
                    $success = "Photo ajoutée avec succès!";
                } else {
                    $error = "Erreur lors de l'envoi du fichier.";
                }
            } else {
                $error = "Format non supporté ou fichier trop lourd (max 5 Mo).";
            }
        }
    }

    // 4. Supprimer une photo d'événement
    if (isset($_POST['action']) && $_POST['action'] === 'delete_event_photo') {
        $photo_id = (int) $_POST['photo_id'];
        try {
            $stmt = $pdo->prepare("SELECT image_path FROM event_images WHERE id = ?");
            $stmt->execute([$photo_id]);
            $path = $stmt->fetchColumn();

            if ($path && file_exists(__DIR__ . '/' . $path)) {
                @unlink(__DIR__ . '/' . $path);
            }

            $stmt = $pdo->prepare("DELETE FROM event_images WHERE id = ?");
            $stmt->execute([$photo_id]);
            $success = "Photo supprimée avec succès.";
        } catch (PDOException $e) {
            $error = "Erreur SQL : " . $e->getMessage();
        }
    }
}

// --- RÉCUPÉRATION DU CLUB ---
try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               cat.name as category_name,
               u.username as owner_name,
               u.email as owner_email
        FROM clubs c
        LEFT JOIN categories cat ON c.id_category = cat.id
        LEFT JOIN users u ON c.id_owner = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $club = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$club) {
        header("Location: clubs.php");
        exit;
    }
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

// --- RÉCUPÉRATION DES ÉVÉNEMENTS ---
try {
    $stmt = $pdo->prepare("
        SELECT e.*,
               (SELECT COUNT(*) FROM reservations r WHERE r.id_event = e.id AND r.status='confirmed') as participant_count
        FROM events e
        WHERE e.id_club = ?
        ORDER BY e.event_date DESC
    ");
    $stmt->execute([$id]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $events = [];
}

$today = date('Y-m-d');
$futureEvents = [];
$pastEvents = [];

foreach ($events as $event) {
    if ($event['event_date'] >= $today) {
        $futureEvents[] = $event;
    } else {
        $pastEvents[] = $event;
    }
}

// --- RÉCUPÉRATION DES AVIS POUR LES ÉVÉNEMENTS PASSÉS ---
$reviewsByEvent = [];
$eventIds = array_column($pastEvents, 'id');

if (!empty($eventIds)) {
    try {
        $placeholders = implode(',', array_fill(0, count($eventIds), '?'));
        $stmt = $pdo->prepare("
            SELECT r.*, u.username
            FROM reviews r
            JOIN users u ON r.id_user = u.id
            WHERE r.id_event IN ($placeholders)
            ORDER BY r.created_at DESC
        ");
        $stmt->execute($eventIds);
        $allReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($allReviews as $review) {
            $reviewsByEvent[$review['id_event']][] = $review;
        }
    } catch (PDOException $e) {
    }
}

// --- RÉCUPÉRATION DE TOUTES LES IMAGES (POUR LA GALERIE UNIFIÉE) ---
$allGalleryImages = [];
if (!empty($events)) {
    try {
        $eIds = array_column($events, 'id');
        $placeholders = implode(',', array_fill(0, count($eIds), '?'));
        $stmt = $pdo->prepare("
            SELECT ei.*, e.title as event_title, e.event_date
            FROM event_images ei
            JOIN events e ON ei.id_event = e.id
            WHERE ei.id_event IN ($placeholders)
            ORDER BY e.event_date DESC, ei.created_at DESC
        ");
        $stmt->execute($eIds);
        $allGalleryImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Organiser les images par événement pour les boutons de gestion
$imagesByEvent = [];
foreach ($allGalleryImages as $img) {
    $imagesByEvent[$img['id_event']][] = $img;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | <?= htmlspecialchars($club['name']) ?></title>

    <!-- Feuille de styles principale -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Libraries -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Script principal -->
    <script src="js/script.js"></script>

    <style>
        .fade-in {
            animation: fadeIn 0.5s ease-out forwards;
            opacity: 0;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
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
                <a href="clubs.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1 flex items-center gap-1">
                    <i data-lucide="users" class="w-4 h-4"></i> Clubs
                </a>
                <a href="events.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Événements
                </a>
                <a href="requests.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="inbox" class="w-4 h-4"></i> Demandes</a>
                <a href="activity_logs.php" class="hover:text-indigo-600 transition flex items-center gap-1">
                    <i data-lucide="activity" class="w-4 h-4"></i> Activités</a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <a href="logout.php" class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-500 rounded-lg transition"
                title="Déconnexion">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </div>
    </nav>

    <main class="p-6 max-w-[1400px] mx-auto">
        <!-- Messages -->
        <?php if ($success): ?>
            <div
                class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2 fade-in">
                <i class="fa fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div
                class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2 fade-in">
                <i class="fa fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Fil d'ariane & Bouton Retour -->
        <div class="mb-6 fade-in flex justify-between items-center">
            <div class="flex items-center gap-3">
                <a href="clubs.php"
                    class="w-10 h-10 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-500 hover:text-indigo-600 hover:border-indigo-200 transition">
                    <i class="fa fa-arrow-left"></i>
                </a>
                <div>
                    <h2 class="text-2xl font-bold text-slate-800">Détails du Club</h2>
                    <p class="text-slate-500">Vue approfondie de la gestion du club</p>
                </div>
            </div>
        </div>

        <!-- Section Haut: Info Club -->
        <div
            class="bg-white rounded-3xl p-8 shadow-sm border border-slate-100 fade-in mb-6 flex flex-col md:flex-row gap-8 items-start">
            <div
                class="w-32 h-32 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-5xl font-bold shrink-0 overflow-hidden">
                <?php if ($club['logo']): ?>
                    <img src="<?= htmlspecialchars($club['logo']) ?>" alt="Logo" class="w-full h-full object-cover">
                <?php else: ?>
                    <?= strtoupper(substr($club['name'], 0, 1)) ?>
                <?php endif; ?>
            </div>

            <div class="flex-1">
                <div class="flex items-start justify-between">
                    <div>
                        <h1 class="text-3xl font-bold mb-2 text-slate-800"><?= htmlspecialchars($club['name']) ?></h1>
                        <span
                            class="inline-block px-3 py-1 bg-slate-100 rounded-full text-xs font-semibold text-slate-600 mb-4">
                            <i class="fa fa-folder text-indigo-400 mr-1"></i>
                            <?= htmlspecialchars($club['category_name']) ?>
                        </span>
                    </div>
                    <?php
                    $statusConfig = [
                        'actif' => ['class' => 'bg-emerald-100 text-emerald-700', 'label' => 'Actif'],
                        'en_attente' => ['class' => 'bg-amber-100 text-amber-700', 'label' => 'En attente'],
                        'desactive' => ['class' => 'bg-slate-200 text-slate-600', 'label' => 'Désactivé'],
                        'refuse' => ['class' => 'bg-rose-100 text-rose-700', 'label' => 'Refusé']
                    ];
                    $config = $statusConfig[$club['status']] ?? $statusConfig['en_attente'];
                    ?>
                    <span class="px-4 py-2 rounded-xl text-sm font-bold <?= $config['class'] ?>">
                        <?= $config['label'] ?>
                    </span>
                </div>

                <p class="text-slate-600 mb-6 text-lg leading-relaxed">
                    <?= nl2br(htmlspecialchars($club['description'])) ?>
                </p>

                <div class="flex flex-wrap gap-6 border-t border-slate-100 pt-6">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500">
                            <i class="fa fa-user"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Organisateur</p>
                            <p class="font-semibold text-slate-700">
                                <?= htmlspecialchars($club['owner_name'] ?: 'N/A') ?></p>
                        </div>
                    </div>
                    <?php if ($club['owner_email']): ?>
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500">
                                <i class="fa fa-envelope"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Contact</p>
                                <a href="mailto:<?= htmlspecialchars($club['owner_email']) ?>"
                                    class="font-semibold text-indigo-600 hover:underline"><?= htmlspecialchars($club['owner_email']) ?></a>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500">
                            <i class="fa fa-calendar-alt"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Créé le</p>
                            <p class="font-semibold text-slate-700"><?= date('d/m/Y', strtotime($club['created_at'])) ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Statistiques Rapides -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 mt-5 fade-in" style="animation-delay: 0.1s">
            <div class="bg-indigo-50 p-6 rounded-3xl border border-indigo-100 flex items-center gap-4">
                <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-indigo-600 shadow-sm">
                    <i class="fa fa-calendar-check text-2xl"></i>
                </div>
                <div>
                    <p class="text-3xl font-bold text-indigo-700"><?= count($events) ?></p>
                    <p class="text-sm font-semibold text-indigo-400 uppercase tracking-wider">Total Événements</p>
                </div>
            </div>
            <div class="bg-emerald-50 p-6 rounded-3xl border border-emerald-100 flex items-center gap-4">
                <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-emerald-600 shadow-sm">
                    <i class="fa fa-calendar-plus text-2xl"></i>
                </div>
                <div>
                    <p class="text-3xl font-bold text-emerald-700"><?= count($futureEvents) ?></p>
                    <p class="text-sm font-semibold text-emerald-400 uppercase tracking-wider">À Venir</p>
                </div>
            </div>
            <div class="bg-slate-100 p-6 rounded-3xl border border-slate-200 flex items-center gap-4">
                <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-slate-600 shadow-sm">
                    <i class="fa fa-calendar-minus text-2xl"></i>
                </div>
                <div>
                    <p class="text-3xl font-bold text-slate-700"><?= count($pastEvents) ?></p>
                    <p class="text-sm font-semibold text-slate-400 uppercase tracking-wider">Passés</p>
                </div>
            </div>
        </div>

        <!-- Section Onglets (Événements) -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden fade-in"
            style="animation-delay: 0.2s">
            <div class="flex border-b border-slate-100 bg-slate-50/50">
                <button onclick="switchTab('future')" id="tab-btn-future"
                    class="flex-1 py-4 text-center font-bold text-indigo-600 border-b-2 border-indigo-600 transition">
                    Événements à venir (<?= count($futureEvents) ?>)
                </button>
                <button onclick="switchTab('past')" id="tab-btn-past"
                    class="flex-1 py-4 text-center font-bold text-slate-500 hover:text-slate-700 transition border-b-2 border-transparent">
                    Événements passés (<?= count($pastEvents) ?>)
                </button>
            </div>

            <div class="p-6">
                <!-- FUTURE EVENTS -->
                <div id="tab-future" class="space-y-6">
                    <?php if (empty($futureEvents)): ?>
                        <div class="text-center py-12">
                            <i class="fa fa-calendar-alt text-5xl text-slate-200 mb-4"></i>
                            <p class="text-slate-500 font-medium">Aucun événement à venir pour ce club.</p>
                        </div>
                    <?php else: ?>
                        <div class="grid md:grid-cols-2 lg:grid-cols-2 gap-6">
                            <?php foreach ($futureEvents as $event): ?>
                                <div
                                    class="bg-white rounded-2xl border border-slate-200 hover:border-indigo-200 shadow-sm hover:shadow transition p-6 relative">
                                    <span
                                        class="absolute top-6 right-6 bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full">À
                                        venir</span>

                                    <h3 class="text-xl font-bold text-slate-800 pr-20 mb-2 truncate"
                                        title="<?= htmlspecialchars($event['title']) ?>">
                                        <?= htmlspecialchars($event['title']) ?>
                                    </h3>

                                    <p class="text-sm text-slate-500 mb-4 line-clamp-2 min-h-[40px]">
                                        <?= htmlspecialchars($event['description'] ?? 'Sans description') ?>
                                    </p>

                                    <div class="space-y-2 mb-6">
                                        <div class="flex items-center gap-3 text-sm text-slate-600">
                                            <i class="fa fa-calendar text-indigo-400 w-4 text-center"></i>
                                            <span
                                                class="font-medium"><?= date('d/m/Y à H:i', strtotime($event['event_date'])) ?></span>
                                        </div>
                                        <div class="flex items-center gap-3 text-sm text-slate-600">
                                            <i class="fa fa-map-marker-alt text-rose-400 w-4 text-center"></i>
                                            <span
                                                class="font-medium truncate"><?= htmlspecialchars($event['location'] ?: 'Lieu non spécifié') ?></span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-4 border-t border-slate-100 pt-4 mb-4">
                                        <div class="flex-1">
                                            <p class="text-2xl font-bold text-indigo-600"><?= $event['participant_count'] ?></p>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Inscrits
                                            </p>
                                        </div>
                                        <div class="flex-1 border-l border-slate-100 pl-4">
                                            <p class="text-2xl font-bold text-slate-600"><?= $event['capacity'] ?: '∞' ?></p>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Capacité
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                                        <button onclick='openGalleryModal(<?= json_encode(["id" => $event["id"], "title" => $event["title"], "images" => ($imagesByEvent[$event["id"]] ?? [])], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            class="text-sm px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 rounded-xl font-semibold transition flex items-center gap-2">
                                            <i class="fa fa-camera"></i> Photos (<?= count($imagesByEvent[$event['id']] ?? []) ?>)
                                        </button>
                                        <button
                                            onclick="openEditModal(<?= htmlspecialchars(json_encode($event, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>)"
                                            class="text-sm px-4 py-2 bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 rounded-xl font-semibold transition flex items-center gap-2">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <form method="POST"
                                            onsubmit="return confirm('Voulez-vous vraiment supprimer cet événement ?');"
                                            class="inline">
                                            <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                            <button type="submit" name="delete_event"
                                                class="text-sm px-4 py-2 bg-white border border-rose-200 hover:bg-rose-50 text-rose-500 rounded-xl font-semibold transition flex items-center gap-2">
                                                <i class="fa fa-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- PAST EVENTS -->
                <div id="tab-past" class="hidden space-y-6">
                    <?php if (empty($pastEvents)): ?>
                        <div class="text-center py-12">
                            <i class="fa fa-history text-5xl text-slate-200 mb-4"></i>
                            <p class="text-slate-500 font-medium">Aucun événement passé pour ce club.</p>
                        </div>
                    <?php else: ?>
                        <div class="grid md:grid-cols-2 lg:grid-cols-2 gap-6">
                            <?php foreach ($pastEvents as $event): ?>
                                <?php
                                $reviews = $reviewsByEvent[$event['id']] ?? [];
                                $avg = 0;
                                if (count($reviews)) {
                                    $total = array_sum(array_column($reviews, 'rating'));
                                    $avg = round($total / count($reviews), 1);
                                }
                                ?>
                                <div
                                    class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                                    <div class="p-6 bg-slate-50/50 relative">
                                        <span
                                            class="absolute top-6 right-6 bg-slate-200 text-slate-600 text-xs font-bold px-3 py-1 rounded-full">Passé</span>

                                        <h3 class="text-xl font-bold text-slate-800 pr-20 mb-2 truncate"
                                            title="<?= htmlspecialchars($event['title']) ?>">
                                            <?= htmlspecialchars($event['title']) ?>
                                        </h3>

                                        <p class="text-sm text-slate-500 mb-4 line-clamp-2 min-h-[40px]">
                                            <?= htmlspecialchars($event['description'] ?? 'Sans description') ?>
                                        </p>

                                        <div class="space-y-2">
                                            <div class="flex items-center gap-3 text-sm text-slate-600">
                                                <i class="fa fa-calendar text-slate-400 w-4 text-center"></i>
                                                <span
                                                    class="font-medium"><?= date('d/m/Y à H:i', strtotime($event['event_date'])) ?></span>
                                            </div>
                                            <div class="flex items-center gap-3 text-sm text-slate-600">
                                                <i class="fa fa-map-marker-alt text-slate-400 w-4 text-center"></i>
                                                <span
                                                    class="font-medium truncate"><?= htmlspecialchars($event['location'] ?: 'Lieu non spécifié') ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-6 border-t border-slate-100 flex-grow">
                                        <div class="flex items-center gap-4 mb-4">
                                            <div class="flex-1 text-center">
                                                <p class="text-xl font-bold text-slate-600"><?= $event['participant_count'] ?>
                                                </p>
                                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Gens
                                                </p>
                                            </div>
                                            <div class="flex-1 text-center border-l border-slate-100">
                                                <p class="text-xl font-bold <?= $avg ? 'text-amber-500' : 'text-slate-400' ?>">
                                                    <?= $avg ? $avg : '-' ?></p>
                                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Note
                                                </p>
                                            </div>
                                            <div class="flex-1 text-center border-l border-slate-100">
                                                <p class="text-xl font-bold text-slate-600"><?= count($reviews) ?></p>
                                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Avis
                                                </p>
                                            </div>
                                        </div>
                                        <!-- Actions -->
                                        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 mb-4 relative z-10">
                                            <button onclick='openGalleryModal(<?= json_encode(["id" => $event["id"], "title" => $event["title"], "images" => ($imagesByEvent[$event["id"]] ?? [])], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                class="text-sm px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 rounded-xl font-semibold transition flex items-center gap-2">
                                                <i class="fa fa-camera"></i> Photos (<?= count($imagesByEvent[$event['id']] ?? []) ?>)
                                            </button>
                                            <button
                                                onclick="openEditModal(<?= htmlspecialchars(json_encode($event, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>)"
                                                class="text-sm px-4 py-2 bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 rounded-xl font-semibold transition flex items-center gap-2">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <form method="POST"
                                                onsubmit="return confirm('Voulez-vous vraiment supprimer cet événement ?');"
                                                class="inline">
                                                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                                <button type="submit" name="delete_event"
                                                    class="text-sm px-4 py-2 bg-white border border-rose-200 hover:bg-rose-50 text-rose-500 rounded-xl font-semibold transition flex items-center gap-2">
                                                    <i class="fa fa-trash"></i> Supprimer
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <?php if (!empty($reviews)): ?>
                                        <div
                                            class="bg-slate-50 border-t border-slate-200 p-4 max-h-40 overflow-y-auto custom-scrollbar">
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-3">Derniers
                                                avis</p>
                                            <div class="space-y-3">
                                                <?php foreach ($reviews as $review): ?>
                                                    <div class="bg-white p-3 rounded-xl border border-slate-100 shadow-sm">
                                                        <div class="flex justify-between items-center mb-1">
                                                            <span
                                                                class="text-xs font-bold text-indigo-600"><?= htmlspecialchars($review['username']) ?></span>
                                                            <div class="flex text-amber-400 text-[10px]">
                                                                <?php for ($i = 0; $i < 5; $i++): ?>
                                                                    <i
                                                                        class="<?= $i < $review['rating'] ? 'fa-solid' : 'fa-regular' ?> fa-star"></i>
                                                                <?php endfor; ?>
                                                            </div>
                                                        </div>
                                                        <p class="text-xs text-slate-600 italic">
                                                            "<?= htmlspecialchars($review['comment']) ?>"</p>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- SECTION GALERIE UNIFIÉE -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 mt-8 fade-in overflow-hidden" style="animation-delay: 0.3s">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div>
                    <h3 class="text-xl font-bold text-slate-800">Galerie d'Activités</h3>
                    <p class="text-xs text-slate-500">Toutes les photos des événements de ce club</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 bg-white border border-slate-200 rounded-full text-xs font-bold text-slate-600">
                        <?= count($allGalleryImages) ?> Photos
                    </span>
                </div>
            </div>
            
            <div class="p-6">
                <?php if (empty($allGalleryImages)): ?>
                    <div class="py-12 text-center border-2 border-dashed border-slate-100 rounded-3xl">
                        <i class="fa fa-images text-5xl text-slate-100 mb-4"></i>
                        <p class="text-slate-400">Aucune photo dans la galerie pour le moment.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                        <?php foreach ($allGalleryImages as $img): ?>
                            <div class="group relative aspect-square rounded-2xl overflow-hidden bg-slate-100 border border-slate-100 shadow-sm transition hover:shadow-md hover:-translate-y-1">
                                <img src="<?= htmlspecialchars($img['image_path']) ?>" alt="" class="w-full h-full object-cover">
                                
                                <!-- Overlay avec info événement -->
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex flex-col justify-end p-3">
                                    <p class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-0.5">
                                        <?= date('d/m/Y', strtotime($img['event_date'])) ?>
                                    </p>
                                    <p class="text-xs text-white font-bold truncate">
                                        <?= htmlspecialchars($img['event_title']) ?>
                                    </p>
                                </div>
                                
                                <!-- Bouton de suppression rapide -->
                                <form method="POST" class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <input type="hidden" name="action" value="delete_event_photo">
                                    <input type="hidden" name="photo_id" value="<?= $img['id'] ?>">
                                    <button type="submit" onsubmit="return confirm('Supprimer cette photo ?');" 
                                            class="w-8 h-8 bg-white/90 hover:bg-rose-500 hover:text-white text-rose-500 rounded-lg flex items-center justify-center shadow-lg transition">
                                        <i class="fa fa-trash text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal de Modification d'Événement -->
    <div id="editEventModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 fade-in">
        <div class="bg-white rounded-3xl p-6 w-full max-w-lg mx-4">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold">Modifier l'Événement</h3>
                <button onclick="closeEditModal()" class="p-2 hover:bg-slate-100 rounded-lg">
                    <i class="fa fa-times text-slate-400"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_event">
                <input type="hidden" name="event_id" id="modalEventId">

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Titre *</label>
                        <input type="text" name="title" id="modalTitle" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Date et Heure *</label>
                        <input type="datetime-local" name="event_date" id="modalDate" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Lieu</label>
                        <input type="text" name="location" id="modalLocation"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Capacité max (0 pour
                            illimité)</label>
                        <input type="number" name="capacity" id="modalCapacity" min="0"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Description</label>
                        <textarea name="description" id="modalDescription" rows="3"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>

                <div class="flex gap-3 mt-8">
                    <button type="button" onclick="closeEditModal()"
                        class="flex-1 px-4 py-3 border border-slate-200 rounded-xl hover:bg-slate-50 transition font-semibold text-slate-600">
                        Annuler
                    </button>
                    <button type="submit"
                        class="flex-1 px-4 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition font-semibold">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        lucide.createIcons();

        window.addEventListener('load', () => {
            const loader = document.getElementById('loader');
            if (loader) {
                loader.style.opacity = '0';
                setTimeout(() => loader.style.visibility = 'hidden', 500);
            }
        });

        function switchTab(tab) {
            document.getElementById('tab-future').classList.add('hidden');
            document.getElementById('tab-past').classList.add('hidden');

            document.getElementById('tab-btn-future').classList.remove('text-indigo-600', 'border-indigo-600');
            document.getElementById('tab-btn-future').classList.add('text-slate-500', 'border-transparent');

            document.getElementById('tab-btn-past').classList.remove('text-indigo-600', 'border-indigo-600');
            document.getElementById('tab-btn-past').classList.add('text-slate-500', 'border-transparent');

            if (tab === 'future') {
                document.getElementById('tab-future').classList.remove('hidden');
                document.getElementById('tab-btn-future').classList.add('text-indigo-600', 'border-indigo-600');
                document.getElementById('tab-btn-future').classList.remove('text-slate-500', 'border-transparent');
            } else {
                document.getElementById('tab-past').classList.remove('hidden');
                document.getElementById('tab-btn-past').classList.add('text-indigo-600', 'border-indigo-600');
                document.getElementById('tab-btn-past').classList.remove('text-slate-500', 'border-transparent');
            }
        }

        function openEditModal(eventData) {
            document.getElementById('modalEventId').value = eventData.id;
            document.getElementById('modalTitle').value = eventData.title;
            // Format datetime-local requires YYYY-MM-DDThh:mm
            let eventDate = new Date(eventData.event_date);
            // shift to UTC
            eventDate.setMinutes(eventDate.getMinutes() - eventDate.getTimezoneOffset());
            document.getElementById('modalDate').value = eventDate.toISOString().slice(0, 16);
            document.getElementById('modalLocation').value = eventData.location || '';
            document.getElementById('modalCapacity').value = eventData.capacity || 0;
            document.getElementById('modalDescription').value = eventData.description || '';

            document.getElementById('editEventModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editEventModal').classList.add('hidden');
        }

        // Close modal on click outside
        document.getElementById('editEventModal').addEventListener('click', function (e) {
            if (e.target === this) closeEditModal();
        });

        // Modal Galerie
        function openGalleryModal(data) {
            document.getElementById('galleryModalTitle').innerText = data.title;
            document.getElementById('galleryEventId').value = data.id;
            
            const grid = document.getElementById('galleryModalGrid');
            const emptyState = document.getElementById('galleryEmptyState');
            
            grid.innerHTML = '';
            
            if (data.images.length === 0) {
                grid.classList.add('hidden');
                emptyState.classList.remove('hidden');
            } else {
                grid.classList.remove('hidden');
                emptyState.classList.add('hidden');
                
                data.images.forEach(img => {
                    const div = document.createElement('div');
                    div.className = 'relative aspect-square rounded-xl overflow-hidden group border border-slate-100';
                    div.innerHTML = `
                        <img src="${img.image_path}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                            <form method="POST" onsubmit="return confirm('Supprimer cette photo ?');">
                                <input type="hidden" name="action" value="delete_event_photo">
                                <input type="hidden" name="photo_id" value="${img.id}">
                                <button type="submit" class="w-10 h-10 bg-white text-rose-500 rounded-xl flex items-center justify-center hover:bg-rose-500 hover:text-white transition shadow-xl">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    `;
                    grid.appendChild(div);
                });
            }
            
            document.getElementById('galleryModal').classList.remove('hidden');
        }

        function closeGalleryModal() {
            document.getElementById('galleryModal').classList.add('hidden');
            document.getElementById('fileName').innerText = 'Choisir une photo...';
        }

        document.getElementById('galleryModal').addEventListener('click', function (e) {
            if (e.target === this) closeGalleryModal();
        });
    </script>
</body>

</html>