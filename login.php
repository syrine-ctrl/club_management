<?php
session_start();
include "config.php"; // connexion DB

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        
        // ✅ créer session
        $_SESSION['user_id'] = $user['id'];

        // ✅ redirection vers dashboard
        header("Location: admin/dashboard.php");
        exit();

    } else {
        echo "Mot de passe incorrect";
    }
}
?>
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