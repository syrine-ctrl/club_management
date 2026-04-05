<?php
/**
 * CLUB CONNECT - Gestion des Clubs (Admin)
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

// --- UPLOAD HELPER ---
function uploadClubImage($file, $subDir)
{
    if (empty($file['name']))
        return null;
    $uploadDir = __DIR__ . '/uploads/clubs/' . $subDir . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['error' => 'Format non supporté pour ' . $subDir . '. Utilisez JPG, PNG, WebP ou GIF.'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => 'Image trop lourde (max 5 Mo).'];
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('club_' . $subDir . '_', true) . '.' . $ext;
    $dest = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Erreur lors de l\'envoi du fichier ' . $subDir];
    }
    return ['path' => 'uploads/clubs/' . $subDir . '/' . $filename];
}

// --- GESTION DES ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Activer/Désactiver un club
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $id = (int) $_POST['id'];
        $newStatus = $_POST['new_status'];

        try {
            $stmt = $pdo->prepare("UPDATE clubs SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);

            // Log
            $actionType = ($newStatus === 'actif') ? 'activate' : 'deactivate';
            $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, ?, 'club', ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $id, $actionType, $id, "A " . ($newStatus === 'actif' ? 'activé' : 'désactivé') . " le club"]);

            $success = "Club " . ($newStatus === 'actif' ? 'activé' : 'désactivé') . " avec succès!";
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }

    // Modifier un club
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = (int) $_POST['id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $category = (int) $_POST['id_category'];
        $logo = $_POST['current_logo'] ?? null;
        $cover = $_POST['current_cover'] ?? null;

        // Gestion du logo
        if (!empty($_FILES['logo']['name'])) {
            $res = uploadClubImage($_FILES['logo'], 'logos');
            if (isset($res['error']))
                $error = $res['error'];
            else {
                if ($logo && file_exists(__DIR__ . '/' . $logo))
                    @unlink(__DIR__ . '/' . $logo);
                $logo = $res['path'];
            }
        }

        // Gestion de la couverture
        if (!$error && !empty($_FILES['cover_image']['name'])) {
            $res = uploadClubImage($_FILES['cover_image'], 'covers');
            if (isset($res['error']))
                $error = $res['error'];
            else {
                if ($cover && file_exists(__DIR__ . '/' . $cover))
                    @unlink(__DIR__ . '/' . $cover);
                $cover = $res['path'];
            }
        }

        if (!$error) {
            try {
                $stmt = $pdo->prepare("UPDATE clubs SET name = ?, description = ?, id_category = ?, logo = ?, cover_image = ? WHERE id = ?");
                $stmt->execute([$name, $description, $category, $logo, $cover, $id]);

                // Log
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, id_club, action_type, entity_type, entity_id, description) VALUES (?, ?, 'update', 'club', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $id, $id, "A modifié le club \"$name\""]);

                $success = "Club modifié avec succès!";
            } catch (PDOException $e) {
                $error = "Erreur: " . $e->getMessage();
            }
        }
    }
}

// --- FILTRES ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$category_id = isset($_GET['category_id']) ? (int) $_GET['category_id'] : null;

$whereClause = 'WHERE 1=1';
if ($category_id)
    $whereClause .= " AND c.id_category = $category_id";
if ($filter === 'actif')
    $whereClause .= " AND c.status = 'actif'";
elseif ($filter === 'en_attente')
    $whereClause .= " AND c.status = 'en_attente'";
elseif ($filter === 'desactive')
    $whereClause .= " AND c.status = 'desactive'";

// --- RÉCUPÉRATION DES DONNÉES ---
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

    $query = "
        SELECT c.*, 
               u.username as owner_name, 
               cat.name as category_name,
               cat.icon as category_icon,
               cat.color_theme as category_color,
               (SELECT COUNT(*) FROM events WHERE id_club = c.id) as event_count,
               COALESCE(cs.total_participants, 0) as total_participants,
               COALESCE(cs.avg_rating, 0) as avg_rating
        FROM clubs c
        LEFT JOIN users u ON c.id_owner = u.id
        LEFT JOIN categories cat ON c.id_category = cat.id
        LEFT JOIN club_stats cs ON c.id = cs.id_club
        $whereClause
        ORDER BY c.created_at DESC
    ";
    $clubs = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

    // Stats global
    $statWhere = $category_id ? "WHERE id_category = $category_id" : "";
    $rawStats = $pdo->query("SELECT status, COUNT(*) as count FROM clubs $statWhere GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    $stats = ['total' => 0, 'actif' => 0, 'en_attente' => 0, 'desactive' => 0];
    foreach ($rawStats as $s) {
        $stats['total'] += $s['count'];
        if (isset($stats[$s['status']]))
            $stats[$s['status']] = $s['count'];
    }
} catch (PDOException $e) {
    $clubs = [];
    $categories = [];
    $error = "Erreur SQL: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Clubs</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/script.js"></script>
    <style>
        .club-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .club-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .logo-overlap {
            position: absolute;
            bottom: -20px;
            left: 20px;
            border: 3px solid white;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            z-index: 10;
        }

        .status-badge {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 4px 12px;
            border-radius: 9999px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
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

    <nav class="bg-white border-b border-slate-100 px-6 py-3 flex justify-between items-center sticky top-0 z-40">
        <div class="flex items-center gap-6">
            <a href="dashboard.php" class="flex items-center gap-2">
                <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 text-white"></i>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-indigo-600">CLUB CONNECT</h1>
            </a>
            <div class="hidden md:flex gap-5 text-sm font-medium text-slate-500">
                <a href="dashboard.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
                        data-lucide="layout-dashboard" class="w-4 h-4"></i> Vue d'ensemble</a>
                <a href="categories.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
                        data-lucide="folder" class="w-4 h-4"></i> Catégories</a>
                <a href="clubs.php" class="text-indigo-600 border-b-2 border-indigo-600 pb-1 flex items-center gap-1"><i
                        data-lucide="users" class="w-4 h-4"></i> Clubs</a>
                <a href="events.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
                        data-lucide="calendar" class="w-4 h-4"></i> Événements</a>
                <a href="requests.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
                        data-lucide="inbox" class="w-4 h-4"></i> Demandes</a>
                <a href="activity_logs.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
                        data-lucide="activity" class="w-4 h-4"></i> Activités</a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <a href="logout.php" class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-500 rounded-lg transition"
                title="Déconnexion"><i data-lucide="log-out" class="w-5 h-5"></i></a>
        </div>
    </nav>

    <main class="p-6 max-w-[1600px] mx-auto">
        <!-- Alerts -->
        <?php if ($success): ?>
            <div
                class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2">
                <i class="fa fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2"><i
                    class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Filters & Header -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
            <div class="space-y-1">
                <h2 class="text-2xl font-bold text-slate-800">Gestion des Clubs</h2>
                <div class="flex items-center gap-2 text-slate-500 text-sm">
                    <span
                        class="px-2 py-0.5 bg-slate-100 rounded-md font-bold text-slate-700"><?= $stats['total'] ?></span>
                    Clubs au total
                </div>
            </div>

            <div class="flex flex-wrap gap-3 items-center">
                <div class="flex bg-white rounded-xl p-1 border border-slate-200 shadow-sm">
                    <?php
                    $catUrl = $category_id ? "&category_id=$category_id" : "";
                    $filters = ['all' => 'Tous', 'actif' => 'Actifs', 'en_attente' => 'À valider', 'desactive' => 'Suspendus'];
                    foreach ($filters as $k => $v): ?>
                        <a href="?filter=<?= $k ?><?= $catUrl ?>"
                            class="px-4 py-2 rounded-lg text-sm font-bold transition-all <?= $filter === $k ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-500 hover:text-slate-800' ?>">
                            <?= $v ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <select onchange="window.location.href='?filter=<?= $filter ?>&category_id='+this.value"
                    class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold focus:ring-2 focus:ring-indigo-500 outline-none shadow-sm">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $category_id == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- CLUBS GRID -->
        <?php if (empty($clubs)): ?>
            <div class="bg-white rounded-3xl border border-dashed border-slate-200 py-32 text-center">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa fa-users text-4xl text-slate-200"></i>
                </div>
                <p class="text-slate-400 font-bold">Aucun club ne correspond à votre recherche.</p>
                <a href="clubs.php"
                    class="text-indigo-600 text-sm font-bold hover:underline mt-2 inline-block">Réinitialiser les
                    filtres</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                <?php foreach ($clubs as $club): 
                    $catColor = $club['category_color'] ?: '#4f46e5';
                    ?>
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden club-card flex flex-col relative group">

                        <!-- Lien vers les détails du club -->
                        <a href="club_details.php?id=<?= $club['id'] ?>" class="flex-1 flex flex-col group/card-link">
                            <!-- Image de Couverture -->
                            <div class="relative h-36 flex-shrink-0" style="background: linear-gradient(135deg, <?= htmlspecialchars($catColor) ?>22, <?= htmlspecialchars($catColor) ?>55);">
                                <?php if (!empty($club['cover_image']) && file_exists(__DIR__ . '/' . $club['cover_image'])): ?>
                                    <img src="<?= htmlspecialchars($club['cover_image']) ?>" alt="" class="w-full h-full object-cover">
                                    <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(0,0,0,0.4) 0%, transparent 60%);"></div>
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center opacity-20">
                                        <i class="fa fa-image text-3xl"></i>
                                    </div>
                                <?php endif; ?>

                                <!-- Logo circular Overlap -->
                                <div class="logo-overlap w-16 h-16 rounded-2xl bg-white overflow-hidden flex items-center justify-center shadow-lg">
                                    <?php if ($club['logo'] && file_exists(__DIR__ . '/' . $club['logo'])): ?>
                                        <img src="<?= htmlspecialchars($club['logo']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="text-xl font-black" style="color: <?= htmlspecialchars($catColor) ?>">
                                            <?= strtoupper(substr($club['name'], 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Badge Catégorie (Top Left) -->
                                <div class="absolute top-4 left-4 h-9 px-3 rounded-xl flex items-center justify-center shadow-md text-white text-xs font-bold gap-2"
                                    style="background-color: <?= htmlspecialchars($catColor) ?>">
                                    <i class="fa <?= htmlspecialchars($club['category_icon'] ?: 'fa-users') ?>"></i>
                                    <span class="hidden sm:inline"><?= htmlspecialchars($club['category_name'] ?: 'Général') ?></span>
                                </div>

                                <!-- Status Badge (Top Right) -->
                                <div class="absolute top-4 right-4">
                                    <?php
                                    $statusMap = [
                                        'actif' => ['bg' => 'bg-emerald-500', 'label' => 'Actif'],
                                        'en_attente' => ['bg' => 'bg-amber-500', 'label' => 'En attente'],
                                        'desactive' => ['bg' => 'bg-slate-500', 'label' => 'Suspendu'],
                                        'refuse' => ['bg' => 'bg-rose-500', 'label' => 'Refusé']
                                    ];
                                    $st = $statusMap[$club['status']] ?? $statusMap['en_attente'];
                                    ?>
                                    <span class="status-badge <?= $st['bg'] ?> text-white">
                                        <?= $st['label'] ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Contenu -->
                            <div class="pt-8 px-5 pb-5 flex-1 flex flex-col">
                                <div class="mb-4">
                                    <h3 class="font-bold text-slate-800 text-lg mb-0.5 truncate group-hover/card-link:text-indigo-600 transition-colors"><?= htmlspecialchars($club['name']) ?></h3>
                                    <p class="text-xs text-slate-400 flex items-center gap-1">
                                        <i data-lucide="user" class="w-3 h-3"></i> <?= htmlspecialchars($club['owner_name']) ?>
                                    </p>
                                </div>

                                <?php if (!empty($club['description'])): ?>
                                    <p class="text-sm text-slate-500 line-clamp-2 mb-4 flex-1">
                                        <?= htmlspecialchars($club['description']) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-sm text-slate-300 italic mb-4 flex-1">Aucune description</p>
                                <?php endif; ?>

                                <!-- Stats Layout -->
                                <div class="flex items-center gap-3 py-3 border-t border-b border-slate-100 mb-0">
                                    <div class="text-center flex-1">
                                        <p class="text-lg font-bold" style="color: <?= htmlspecialchars($catColor) ?>">
                                            <?= $club['event_count'] ?>
                                        </p>
                                        <p class="text-[9px] uppercase tracking-wider text-slate-400 font-bold">Events</p>
                                    </div>
                                    <div class="text-center flex-1 border-l border-slate-100">
                                        <p class="text-lg font-bold text-slate-700"><?= $club['total_participants'] ?></p>
                                        <p class="text-[9px] uppercase tracking-wider text-slate-400 font-bold">Membres</p>
                                    </div>
                                    <div class="text-center flex-1 border-l border-slate-100">
                                        <p class="text-lg font-bold <?= $club['avg_rating'] > 0 ? 'text-amber-500' : 'text-slate-300' ?>">
                                            <?= $club['avg_rating'] > 0 ? number_format($club['avg_rating'], 1) : '-' ?>
                                        </p>
                                        <p class="text-[9px] uppercase tracking-wider text-slate-400 font-bold">Note</p>
                                    </div>
                                </div>
                            </div>
                        </a>

                        <!-- Actions -->
                        <div class="p-5 pt-0 flex gap-2">
                            <a href="club_details.php?id=<?= $club['id'] ?>" 
                                class="flex-1 text-sm px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold transition flex items-center justify-center gap-2">
                                <i class="fa fa-eye"></i> Détails
                            </a>
                            <button onclick='openEditClubModal(<?= json_encode($club, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                    class="text-sm px-3 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 rounded-xl font-bold transition flex items-center justify-center">
                                <i class="fa fa-edit"></i>
                            </button>
                            
                            <?php if ($club['status'] === 'actif'): ?>
                                <form method="POST" class="inline m-0">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $club['id'] ?>">
                                    <input type="hidden" name="new_status" value="desactive">
                                    <button type="submit" class="w-10 h-10 flex items-center justify-center bg-rose-50 hover:bg-rose-100 text-rose-500 rounded-xl transition-all" title="Désactiver">
                                        <i class="fa fa-ban"></i>
                                    </button>
                                </form>
                            <?php elseif ($club['status'] === 'desactive'): ?>
                                <form method="POST" class="inline m-0">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $club['id'] ?>">
                                    <input type="hidden" name="new_status" value="actif">
                                    <button type="submit" class="w-10 h-10 flex items-center justify-center bg-emerald-50 hover:bg-emerald-100 text-emerald-500 rounded-xl transition-all" title="Activer">
                                        <i class="fa fa-check-circle"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- MODAL MODIFICATION -->
    <div id="editModal"
        class="hidden fixed inset-0 z-[110] bg-slate-900/40 backdrop-blur-sm flex items-center justify-center transition-opacity opacity-0">
        <div class="bg-white p-6 rounded-[2.5rem] w-full max-w-xl mx-4 shadow-3xl transform scale-95 transition-all overflow-y-auto max-h-[90vh] custom-scrollbar"
            id="editModalContent">
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h3 class="text-2xl font-bold text-slate-800">Modifier le Club</h3>
                    <p class="text-slate-400 text-sm">Mettez à jour les informations du club</p>
                </div>
                <button onclick="closeModal('editModal')"
                    class="w-12 h-12 bg-slate-50 text-slate-400 hover:text-rose-500 hover:bg-rose-50 rounded-2xl flex items-center justify-center transition-all">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <input type="hidden" name="current_logo" id="editCurrentLogo">
                <input type="hidden" name="current_cover" id="editCurrentCover">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Nom du club *</label>
                        <input type="text" name="name" id="editName" required
                            class="w-full px-5 py-3.5 bg-slate-50 bg-white border border-slate-200 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 outline-none transition-all">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Description</label>
                        <textarea name="description" id="editDescription" rows="3"
                            class="w-full px-5 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 outline-none transition-all resize-none"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Catégorie</label>
                        <select name="id_category" id="editCategory"
                            class="w-full px-5 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 outline-none transition-all">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Layout for files -->
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Logo -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Logo du Club</label>
                            <label
                                class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-200 rounded-2xl cursor-pointer hover:bg-indigo-50 hover:border-indigo-200 transition-all p-4 text-center">
                                <div id="logoPreviewContainer" class="hidden mb-2">
                                    <img id="logoPreview" class="w-12 h-12 rounded-lg object-cover shadow-sm">
                                </div>
                                <div id="logoUploadPrompt">
                                    <i class="fa fa-camera text-slate-300 text-xl mb-1"></i>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase mt-1">Changer logo</p>
                                </div>
                                <input type="file" name="logo" accept="image/*" class="hidden"
                                    onchange="handlePreview(this, 'logoPreview', 'logoPreviewContainer', 'logoUploadPrompt')">
                            </label>
                        </div>

                        <!-- Cover -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Image de Couverture</label>
                            <label
                                class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-200 rounded-2xl cursor-pointer hover:bg-indigo-50 hover:border-indigo-200 transition-all p-4 text-center">
                                <div id="coverPreviewContainer" class="hidden mb-2">
                                    <img id="coverPreview" class="w-20 h-10 rounded-lg object-cover shadow-sm">
                                </div>
                                <div id="coverUploadPrompt">
                                    <i class="fa fa-image text-slate-300 text-xl mb-1"></i>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase mt-1">Changer bannière</p>
                                </div>
                                <input type="file" name="cover_image" accept="image/*" class="hidden"
                                    onchange="handlePreview(this, 'coverPreview', 'coverPreviewContainer', 'coverUploadPrompt')">
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex gap-4 pt-4">
                    <button type="button" onclick="closeModal('editModal')"
                        class="flex-1 px-6 py-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-2xl font-bold transition-all">Annuler</button>
                    <button type="submit"
                        class="flex-1 px-6 py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-bold shadow-lg shadow-indigo-600/20 transition-all">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        window.addEventListener('load', () => {
            document.getElementById('loader').classList.add('opacity-0');
            setTimeout(() => document.getElementById('loader').style.display = 'none', 500);
        });

        function openModal(id) {
            const m = document.getElementById(id);
            const c = document.getElementById(id + 'Content');
            m.classList.remove('hidden');
            setTimeout(() => {
                m.classList.replace('opacity-0', 'opacity-100');
                c.classList.replace('scale-95', 'scale-100');
            }, 10);
        }

        function closeModal(id) {
            const m = document.getElementById(id);
            const c = document.getElementById(id + 'Content');
            m.classList.replace('opacity-100', 'opacity-0');
            c.classList.replace('scale-100', 'scale-95');
            setTimeout(() => m.classList.add('hidden'), 300);
        }

        function handlePreview(input, imgId, containerId, promptId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    document.getElementById(imgId).src = e.target.result;
                    document.getElementById(containerId).classList.remove('hidden');
                    if (promptId) document.getElementById(promptId).classList.add('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function openEditClubModal(club) {
            document.getElementById('editId').value = club.id;
            document.getElementById('editName').value = club.name;
            document.getElementById('editDescription').value = club.description || '';
            document.getElementById('editCategory').value = club.id_category || '';
            document.getElementById('editCurrentLogo').value = club.logo || '';
            document.getElementById('editCurrentCover').value = club.cover_image || '';

            // Reset previews
            document.getElementById('logoPreviewContainer').classList.add('hidden');
            document.getElementById('logoUploadPrompt').classList.remove('hidden');
            document.getElementById('coverPreviewContainer').classList.add('hidden');
            document.getElementById('coverUploadPrompt').classList.remove('hidden');

            openModal('editModal');
        }

        document.getElementById('editModal').addEventListener('click', e => { if (e.target.id === 'editModal') closeModal('editModal'); });
    </script>
</body>

</html>