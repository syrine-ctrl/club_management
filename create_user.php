<?php
require 'config.php'; // connexion à la base

$username = "isitcom";
$email = "isitcom@club.com";
$password = "123456"; // mot de passe en clair
$role = "admin";

// Hacher le mot de passe
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insérer dans la table users
$stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $email, $hashed_password, $role]);

echo "Utilisateur créé avec succès !";
?>