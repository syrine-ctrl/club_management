<?php
/**
 * REPAIR DATABASE - Club Connect
 * This script removes duplicates and enforces unique constraints.
 */
require "config.php";

echo "<h1>🛠 Réparation de la base de données</h1>";

try {
    // 1. CLEANUP DUPLICATE CATEGORIES
    echo "<h3>1. Nettoyage des catégories en double...</h3>";
    $stmt = $pdo->query("SELECT name, COUNT(*) as count FROM categories GROUP BY name HAVING count > 1");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($duplicates as $dup) {
        $name = $dup['name'];
        echo "Traitement de la catégorie : <b>$name</b>... ";

        // Get all IDs for this name, ordered by ID
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? ORDER BY id ASC");
        $stmt->execute([$name]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $masterId = array_shift($ids); // Keep the first one
        $redundantIds = $ids;

        if (!empty($redundantIds)) {
            $placeholders = implode(',', array_fill(0, count($redundantIds), '?'));
            
            // Reassign clubs
            $stmt = $pdo->prepare("UPDATE clubs SET id_category = ? WHERE id_category IN ($placeholders)");
            $stmt->execute(array_merge([$masterId], $redundantIds));
            echo "Rechargé " . $stmt->rowCount() . " clubs. ";

            // Delete duplicates
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id IN ($placeholders)");
            $stmt->execute($redundantIds);
            echo "Supprimé " . count($redundantIds) . " doublons.<br>";
        }
    }

    // 2. CLEANUP DUPLICATE CLUBS
    echo "<h3>2. Nettoyage des clubs en double...</h3>";
    $stmt = $pdo->query("SELECT name, id_owner, COUNT(*) as count FROM clubs GROUP BY name, id_owner HAVING count > 1");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($duplicates as $dup) {
        $name = $dup['name'];
        $owner = $dup['id_owner'];
        echo "Traitement du club : <b>$name</b> (Propriétaire ID: $owner)... ";

        $stmt = $pdo->prepare("SELECT id FROM clubs WHERE name = ? AND id_owner = ? ORDER BY id ASC");
        $stmt->execute([$name, $owner]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $masterId = array_shift($ids);
        $redundantIds = $ids;

        if (!empty($redundantIds)) {
            $placeholders = implode(',', array_fill(0, count($redundantIds), '?'));
            
            // Reassign events
            $stmt = $pdo->prepare("UPDATE events SET id_club = ? WHERE id_club IN ($placeholders)");
            $stmt->execute(array_merge([$masterId], $redundantIds));

            // Reassign members
            $stmt = $pdo->prepare("UPDATE IGNORE club_members SET id_club = ? WHERE id_club IN ($placeholders)");
            $stmt->execute(array_merge([$masterId], $redundantIds));

            // Delete duplicates
            $stmt = $pdo->prepare("DELETE FROM clubs WHERE id IN ($placeholders)");
            $stmt->execute($redundantIds);
            echo "Supprimé " . count($redundantIds) . " doublons.<br>";
        }
    }

    // 3. ENFORCE UNIQUE CONSTRAINTS
    echo "<h3>3. Ajout des contraintes d'unicité...</h3>";
    try {
        $pdo->exec("ALTER TABLE categories ADD UNIQUE (name)");
        echo "Contrainte UNIQUE sur categories(name) ajoutée.<br>";
    } catch (PDOException $e) { echo "Note: " . $e->getMessage() . "<br>"; }

    try {
        $pdo->exec("ALTER TABLE clubs ADD UNIQUE (name)");
        echo "Contrainte UNIQUE sur clubs(name) ajoutée.<br>";
    } catch (PDOException $e) { echo "Note: " . $e->getMessage() . "<br>"; }

    // 4. SYNC CLUB STATS
    echo "<h3>4. Synchronisation des statistiques...</h3>";
    // Ensure one stats row per club
    $pdo->exec("INSERT IGNORE INTO club_stats (id_club) SELECT id FROM clubs");
    echo "Statistiques initialisées pour tous les clubs.<br>";

    echo "<h2 style='color:green;'>✅ RÉPARATION TERMINÉE !</h2>";
    echo "<p><a href='clubs.php'>Retourner à la gestion des clubs</a></p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ ERREUR : " . $e->getMessage() . "</h2>";
}
?>
