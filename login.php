<?php
session_start();
require 'config.php';

if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

if($user && password_verify($password, $user['password'])){
    $_SESSION['user'] = $user['username'];
    header("Location: index.php");
} else {
    $error = "Email ou mot de passe incorrect";
}
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Connexion</title>
</head>
<body>
<h2>Connexion</h2>
<?php if(isset($error)) echo "<p>$error</p>"; ?>
<form method="POST">
    Email: <input type="email" name="email" required><br>
    Mot de passe: <input type="password" name="password" required><br>
    <input type="submit" name="login" value="Se connecter">
</form>
</body>
</html>