<?php
$password = "123456"; // mot de passe en clair que tu veux hacher
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
echo $hashed_password;
?>