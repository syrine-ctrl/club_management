<?php
/**
 * CLUB CONNECT - Gestion des Catégories (Admin)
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
function uploadCoverImage($file)
{
    $uploadDir = __DIR__ . '/uploads/categories/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['error' => 'Format non supporté. Utilisez JPG, PNG, WebP ou GIF.'];
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        return ['error' => 'Image trop lourde (max 3 Mo).'];
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('cat_', true) . '.' . $ext;
    $dest = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Erreur lors de l\'envoi du fichier.'];
    }
    return ['path' => 'uploads/categories/' . $filename];
}

// --- GESTION DES ACTIONS CRUD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // AJOUTER
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $name = trim($_POST['name']);
        $icon = trim($_POST['icon']) ?: 'fa-folder';
        $description = trim($_POST['description'] ?? '');
        $color_theme = trim($_POST['color_theme'] ?? '#4f46e5');
        $cover_image = '';

        if (!empty($_FILES['cover_image']['name'])) {
            $result = uploadCoverImage($_FILES['cover_image']);
            if (isset($result['error'])) {
                $error = $result['error'];
            } else {
                $cover_image = $result['path'];
            }
        }

        if (empty($name)) {
            $error = "Le nom de la catégorie est obligatoire.";
        } elseif (!$error) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                $stmt->execute([$name]);
                if ($stmt->fetch()) {
                    $error = "Cette catégorie existe déjà.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO categories (name, icon, description, color_theme, cover_image) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $icon, $description, $color_theme, $cover_image]);
                    $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, action_type, entity_type, description) VALUES (?, 'create', 'category', ?)");
                    $stmt->execute([$_SESSION['user_id'], "A créé la catégorie \"$name\""]);
                    $success = "Catégorie ajoutée avec succès!";
                }
            } catch (PDOException $e) {
                $error = "Erreur: " . $e->getMessage();
            }
        }
    }

    // MODIFIER
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = (int) $_POST['id'];
        $name = trim($_POST['name']);
        $icon = trim($_POST['icon']) ?: 'fa-folder';
        $description = trim($_POST['description'] ?? '');
        $color_theme = trim($_POST['color_theme'] ?? '#4f46e5');
        $cover_image = trim($_POST['current_cover'] ?? '');

        if (!empty($_FILES['cover_image']['name'])) {
            $result = uploadCoverImage($_FILES['cover_image']);
            if (isset($result['error'])) {
                $error = $result['error'];
            } else {
                // Delete old image
                if ($cover_image && file_exists(__DIR__ . '/' . $cover_image)) {
                    @unlink(__DIR__ . '/' . $cover_image);
                }
                $cover_image = $result['path'];
            }
        }

        if (empty($name)) {
            $error = "Le nom de la catégorie est obligatoire.";
        } elseif (!$error) {
            try {
                $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $oldName = $stmt->fetchColumn();
                $stmt = $pdo->prepare("UPDATE categories SET name=?, icon=?, description=?, color_theme=?, cover_image=? WHERE id=?");
                $stmt->execute([$name, $icon, $description, $color_theme, $cover_image, $id]);
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, action_type, entity_type, entity_id, description) VALUES (?, 'update', 'category', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $id, "A modifié la catégorie \"$oldName\""]);
                $success = "Catégorie modifiée avec succès!";
            } catch (PDOException $e) {
                $error = "Erreur: " . $e->getMessage();
            }
        }
    }

    // SUPPRIMER
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = (int) $_POST['id'];
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM clubs WHERE id_category = ?");
            $stmt->execute([$id]);
            $clubCount = $stmt->fetchColumn();
            if ($clubCount > 0) {
                $error = "Impossible de supprimer: cette catégorie contient $clubCount club(s).";
            } else {
                $stmt = $pdo->prepare("SELECT name, cover_image FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $cat = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($cat['cover_image'] && file_exists(__DIR__ . '/' . $cat['cover_image'])) {
                    @unlink(__DIR__ . '/' . $cat['cover_image']);
                }
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $stmt = $pdo->prepare("INSERT INTO activity_logs (id_user, action_type, entity_type, entity_id, description) VALUES (?, 'delete', 'category', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $id, "A supprimé la catégorie \"{$cat['name']}\""]);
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
               (SELECT COUNT(*) FROM clubs WHERE id_category = c.id AND status = 'actif') as active_clubs_count,
               (SELECT COUNT(*) FROM clubs WHERE id_category = c.id) as total_clubs_count,
               (SELECT COUNT(*) FROM events e JOIN clubs cl ON e.id_club = cl.id WHERE cl.id_category = c.id) as event_count
        FROM categories c
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
    $error = "Erreur de base de données: " . $e->getMessage();
}

// Palette de couleurs prédéfinies
$colors = [
    '#4f46e5' => 'Indigo',
    '#0ea5e9' => 'Bleu Ciel',
    '#10b981' => 'Émeraude',
    '#f59e0b' => 'Ambre',
    '#ef4444' => 'Rouge',
    '#ec4899' => 'Rose',
    '#8b5cf6' => 'Violet',
    '#14b8a6' => 'Turquoise',
    '#f97316' => 'Orange',
    '#64748b' => 'Ardoise',
];
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Connect | Catégories</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/script.js"></script>
    <style>
        .card-hover {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .color-dot {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.15s;
        }

        .color-dot.selected {
            border-color: #1e293b;
            transform: scale(1.2);
        }

        .cover-preview {
            width: 100%;
            height: 140px;
            object-fit: cover;
            border-radius: 12px;
        }

        .modal-backdrop {
            backdrop-filter: blur(6px);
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
                <a href="dashboard.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
                        data-lucide="layout-dashboard" class="w-4 h-4"></i> Vue d'ensemble</a>
                <a href="categories.php"
                    class="text-indigo-600 border-b-2 border-indigo-600 pb-1 flex items-center gap-1"><i
                        data-lucide="folder" class="w-4 h-4"></i> Catégories</a>
                <a href="clubs.php" class="hover:text-indigo-600 transition flex items-center gap-1"><i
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
                title="Déconnexion">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </div>
    </nav>

    <main class="p-6 max-w-[1400px] mx-auto">

        <!-- Messages -->
        <?php if ($success): ?>
            <div
                class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2">
                <i class="fa fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-2">
                <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- En-tête -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Gestion des Catégories</h2>
                <p class="text-slate-500">Organisez vos clubs par catégories</p>
            </div>
            <button onclick="openModal('addModal')"
                class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-semibold flex items-center gap-2 transition shadow-sm">
                <i class="fa fa-plus"></i> Nouvelle Catégorie
            </button>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-indigo-600"><?= count($categories) ?></p>
                <p class="text-sm text-slate-500">Total Catégories</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-emerald-600">
                    <?= array_sum(array_column($categories, 'active_clubs_count')) ?>
                </p>
                <p class="text-sm text-slate-500">Clubs Actifs</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-amber-600"><?= array_sum(array_column($categories, 'event_count')) ?>
                </p>
                <p class="text-sm text-slate-500">Événements</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-3xl font-bold text-rose-600">
                    <?= count(array_filter($categories, fn($c) => $c['total_clubs_count'] == 0)) ?>
                </p>
                <p class="text-sm text-slate-500">Sans Clubs</p>
            </div>
        </div>

        <!-- GRILLE DE CARTES -->
        <?php if (empty($categories)): ?>
            <div class="bg-white rounded-3xl border border-dashed border-slate-200 py-20 text-center">
                <i class="fa fa-folder-open text-5xl text-slate-200 mb-4"></i>
                <p class="text-slate-400 font-medium">Aucune catégorie. Créez-en une !</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($categories as $cat):
                    $color = $cat['color_theme'] ?? '#4f46e5';
                    $colorName = $colors[$color] ?? 'Personnalisée';
                    ?>
                    <div
                        class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden card-hover flex flex-col">

                        <!-- Lien vers les clubs de la catégorie -->
                        <a href="clubs.php?category_id=<?= $cat['id'] ?>" class="flex-1 flex flex-col group/card-link">
                            <!-- Image de Couverture -->
                            <div class="relative h-36 flex-shrink-0"
                                style="background: linear-gradient(135deg, <?= htmlspecialchars($color) ?>22, <?= htmlspecialchars($color) ?>55);">
                                <?php if (!empty($cat['cover_image']) && file_exists(__DIR__ . '/' . $cat['cover_image'])): ?>
                                    <img src="<?= htmlspecialchars($cat['cover_image']) ?>" alt="" class="w-full h-full object-cover">
                                    <div class="absolute inset-0"
                                        style="background: linear-gradient(to top, rgba(0,0,0,0.5) 0%, transparent 60%);"></div>
                                <?php endif; ?>

                                <!-- Badge icône -->
                                <div class="absolute top-4 left-4 w-11 h-11 rounded-xl flex items-center justify-center shadow-md text-white text-lg"
                                    style="background-color: <?= htmlspecialchars($color) ?>">
                                    <i class="fa <?= htmlspecialchars($cat['icon']) ?>"></i>
                                </div>

                                <!-- Dot couleur -->
                                <div class="absolute top-4 right-4 w-4 h-4 rounded-full border-2 border-white shadow-sm"
                                    style="background-color: <?= htmlspecialchars($color) ?>"
                                    title="<?= htmlspecialchars($colorName) ?>"></div>
                            </div>

                            <!-- Contenu -->
                            <div class="p-5 flex-1 flex flex-col">
                                <h3 class="font-bold text-slate-800 text-lg mb-1 truncate group-hover/card-link:text-indigo-600 transition-colors"><?= htmlspecialchars($cat['name']) ?>
                                </h3>

                                <?php if (!empty($cat['description'])): ?>
                                    <p class="text-sm text-slate-500 line-clamp-2 mb-3 flex-1">
                                        <?= htmlspecialchars($cat['description']) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-sm text-slate-300 italic mb-3 flex-1">Aucune description</p>
                                <?php endif; ?>

                                <!-- Stats -->
                                <div class="flex items-center gap-4 py-3 border-t border-b border-slate-100 mb-0">
                                    <div class="text-center flex-1">
                                        <p class="text-xl font-bold" style="color: <?= htmlspecialchars($color) ?>">
                                            <?= $cat['total_clubs_count'] ?>
                                        </p>
                                        <p class="text-[10px] uppercase tracking-wide text-slate-400 font-semibold">Clubs</p>
                                    </div>
                                    <div class="text-center flex-1 border-l border-slate-100">
                                        <p class="text-xl font-bold text-slate-600"><?= $cat['event_count'] ?></p>
                                        <p class="text-[10px] uppercase tracking-wide text-slate-400 font-semibold">Événements</p>
                                    </div>
                                    <div class="text-center flex-1 border-l border-slate-100">
                                        <p class="text-xl font-bold text-emerald-600"><?= $cat['active_clubs_count'] ?></p>
                                        <p class="text-[10px] uppercase tracking-wide text-slate-400 font-semibold">Actifs</p>
                                    </div>
                                </div>
                            </div>
                        </a>

                        <!-- Actions -->
                        <div class="p-5 pt-0 flex gap-2">
                            <button onclick='openEditCategoryModal(<?= json_encode($cat, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                class="flex-1 text-sm px-3 py-2 bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 rounded-xl font-semibold transition flex items-center justify-center gap-2">
                                <i class="fa fa-edit"></i> Modifier
                            </button>
                            <form method="POST" class="inline m-0"
                                onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                <button type="submit"
                                    class="text-sm px-3 py-2 bg-white border border-rose-200 hover:bg-rose-50 text-rose-500 rounded-xl font-semibold transition flex items-center gap-2">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <!-- MODAL AJOUT -->
    <div id="addModal"
        class="hidden fixed inset-0 z-[110] modal-backdrop bg-slate-900/50 flex items-center justify-center transition-opacity opacity-0">
        <div class="bg-white p-6 rounded-3xl w-full max-w-lg mx-4 shadow-2xl transform scale-95 transition-transform overflow-y-auto max-h-[90vh]"
            id="addModalContent">
            <div class="flex justify-between items-center mb-5">
                <h2 class="text-xl font-bold text-slate-800">Ajouter une Catégorie</h2>
                <button onclick="closeModal('addModal')"
                    class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="add">

                <!-- Nom -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nom de la catégorie *</label>
                    <input type="text" name="name" required placeholder="Ex: Sport, Technologie..."
                        class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                    <textarea name="description" rows="3" placeholder="Décrivez brièvement cette catégorie..."
                        class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all resize-none"></textarea>
                </div>

                <!-- Icône -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Icône FontAwesome</label>
                    <input type="text" name="icon" placeholder="Ex: fa-futbol, fa-laptop..."
                        class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                </div>

                <!-- Couleur Thématique -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Couleur Thématique</label>
                    <div class="flex flex-wrap gap-3" id="addColorPicker">
                        <?php foreach ($colors as $hex => $label): ?>
                            <div class="color-dot <?= $hex === '#4f46e5' ? 'selected' : '' ?>"
                                style="background-color: <?= $hex ?>;" 
                                data-color="<?= $hex ?>"
                                title="<?= $label ?>"
                                onclick="selectColor('add', '<?= $hex ?>', this)">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="color_theme" id="addColorInput" value="#4f46e5">
                </div>

                <!-- Image de Couverture -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Image de Couverture</label>
                    <label
                        class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-slate-200 rounded-xl cursor-pointer hover:border-indigo-400 hover:bg-indigo-50 transition-all">
                        <i class="fa fa-cloud-upload-alt text-2xl text-slate-300 mb-1"></i>
                        <span class="text-sm text-slate-400">Cliquer pour choisir une image</span>
                        <span class="text-xs text-slate-300">JPG, PNG, WebP — Max 3 Mo</span>
                        <input type="file" name="cover_image" accept="image/*" class="hidden"
                            onchange="previewImage(this, 'addPreview')">
                    </label>
                    <img id="addPreview" class="hidden mt-2 cover-preview" alt="Aperçu">
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeModal('addModal')"
                        class="px-5 py-2.5 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl font-medium transition-colors">
                        Annuler
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-medium transition-colors">
                        <i class="fa fa-plus mr-1"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL MODIFICATION -->
    <div id="editModal"
        class="hidden fixed inset-0 z-[110] modal-backdrop bg-slate-900/50 flex items-center justify-center transition-opacity opacity-0">
        <div class="bg-white p-6 rounded-3xl w-full max-w-lg mx-4 shadow-2xl transform scale-95 transition-transform overflow-y-auto max-h-[90vh]"
            id="editModalContent">
            <div class="flex justify-between items-center mb-5">
                <h2 class="text-xl font-bold text-slate-800">Modifier la Catégorie</h2>
                <button onclick="closeModal('editModal')"
                    class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <input type="hidden" name="current_cover" id="editCurrentCover">

                <!-- Nom -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nom de la catégorie *</label>
                    <input type="text" name="name" id="editName" required
                        class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                    <textarea name="description" id="editDescription" rows="3"
                        class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all resize-none"></textarea>
                </div>

                <!-- Icône -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Icône FontAwesome</label>
                    <input type="text" name="icon" id="editIcon"
                        class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                </div>

                <!-- Couleur Thématique -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Couleur Thématique</label>
                    <div class="flex flex-wrap gap-3" id="editColorPicker">
                        <?php foreach ($colors as $hex => $label): ?>
                            <div class="color-dot" 
                                style="background-color: <?= $hex ?>;" 
                                data-color="<?= $hex ?>"
                                title="<?= $label ?>"
                                onclick="selectColor('edit', '<?= $hex ?>', this)">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="color_theme" id="editColorInput" value="#4f46e5">
                </div>

                <!-- Image de Couverture -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Image de Couverture</label>
                    <div id="editCurrentCoverPreview" class="mb-2 hidden">
                        <p class="text-xs text-slate-400 mb-1">Image actuelle :</p>
                        <img id="editCurrentCoverImg" class="cover-preview" alt="Image actuelle">
                    </div>
                    <label
                        class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-slate-200 rounded-xl cursor-pointer hover:border-indigo-400 hover:bg-indigo-50 transition-all">
                        <i class="fa fa-cloud-upload-alt text-2xl text-slate-300 mb-1"></i>
                        <span class="text-sm text-slate-400">Changer l'image (optionnel)</span>
                        <span class="text-xs text-slate-300">JPG, PNG, WebP — Max 3 Mo</span>
                        <input type="file" name="cover_image" accept="image/*" class="hidden"
                            onchange="previewImage(this, 'editPreview')">
                    </label>
                    <img id="editPreview" class="hidden mt-2 cover-preview" alt="Aperçu de la nouvelle image">
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeModal('editModal')"
                        class="px-5 py-2.5 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl font-medium transition-colors">
                        Annuler
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-medium transition-colors">
                        <i class="fa fa-save mr-1"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        window.addEventListener('load', () => {
            const loader = document.getElementById('loader');
            loader.style.opacity = '0';
            setTimeout(() => loader.style.visibility = 'hidden', 500);
        });

        // Modal open/close
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + 'Content');
            if (modal) {
                modal.classList.remove('hidden');
                setTimeout(() => {
                    modal.classList.remove('opacity-0');
                    modal.classList.add('opacity-100');
                    if (content) { content.classList.remove('scale-95'); content.classList.add('scale-100'); }
                }, 10);
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            const content = document.getElementById(modalId + 'Content');
            if (modal) {
                modal.classList.remove('opacity-100');
                modal.classList.add('opacity-0');
                if (content) { content.classList.remove('scale-100'); content.classList.add('scale-95'); }
                setTimeout(() => modal.classList.add('hidden'), 300);
            }
        }

        // Close on backdrop click
        document.querySelectorAll('#addModal, #editModal').forEach(modal => {
            modal.addEventListener('click', e => {
                if (e.target === modal) closeModal(modal.id);
            });
        });

        // Color picker
        function selectColor(prefix, hex, el) {
            document.querySelectorAll(`#${prefix}ColorPicker .color-dot`).forEach(d => d.classList.remove('selected'));
            el.classList.add('selected');
            document.getElementById(`${prefix}ColorInput`).value = hex;
        }

        // Image preview
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Open edit modal
        function openEditCategoryModal(cat) {
            document.getElementById('editId').value = cat.id;
            document.getElementById('editName').value = cat.name;
            document.getElementById('editDescription').value = cat.description || '';
            document.getElementById('editIcon').value = cat.icon || '';
            document.getElementById('editCurrentCover').value = cat.cover_image || '';

            // Couleur (sélection du cercle)
            const currentColor = (cat.color_theme || '#4f46e5').toLowerCase();
            document.getElementById('editColorInput').value = currentColor;
            document.querySelectorAll('#editColorPicker .color-dot').forEach(d => {
                d.classList.remove('selected');
                if (d.getAttribute('data-color').toLowerCase() === currentColor) {
                    d.classList.add('selected');
                }
            });

            // Image actuelle
            const coverDiv = document.getElementById('editCurrentCoverPreview');
            const coverImg = document.getElementById('editCurrentCoverImg');
            if (cat.cover_image) {
                coverImg.src = cat.cover_image;
                coverDiv.classList.remove('hidden');
            } else {
                coverDiv.classList.add('hidden');
            }

            // Reset new image preview
            document.getElementById('editPreview').classList.add('hidden');
            document.getElementById('editPreview').src = '';

            openModal('editModal');
        }

        function hexToRgb(hex) {
            const r = parseInt(hex.slice(1, 3), 16);
            const g = parseInt(hex.slice(3, 5), 16);
            const b = parseInt(hex.slice(5, 7), 16);
            return `rgb(${r}, ${g}, ${b})`;
        }
    </script>
</body>

</html>