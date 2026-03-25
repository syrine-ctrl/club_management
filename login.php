<?php
session_start();
require 'config/database.php';

// Si déjà connecté → redirection
if(isset($_SESSION['role'])){
    if($_SESSION['role'] == 'admin'){
        header("Location: admin/dashboard.php");
    } else {
        header("Location: club/dashboard.php");
    }
    exit();
}

$error = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){

    $email = $_POST['email'];
    $password = $_POST['password'];

    // Vérifier si user existe
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if($user){

        // Vérifier mot de passe
        if(password_verify($password, $user['password'])){

            // Vérifier si compte actif
            if($user['status'] == 'active'){

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];

                if($user['role'] == 'admin'){
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: club/dashboard.php");
                }
                exit();

            } else {
                $error = "Compte bloqué !";
            }

        } else {
            $error = "Mot de passe incorrect";
        }

    } else {
        $error = "Email introuvable";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body{
            font-family: Arial;
            background: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        form{
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 300px;
        }
        input{
            width: 100%;
            padding: 10px;
            margin: 10px 0;
        }
        button{
            width: 100%;
            padding: 10px;
            background: #007bff;
            color: white;
            border: none;
        }
        .error{
            color: red;
            text-align: center;
        }
    </style>
</head>

<body>

<form method="POST">

    <h2>Login</h2>

    <?php if($error != ""): ?>
        <p class="error"><?php echo $error; ?></p>
    <?php endif; ?>

    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Mot de passe" required>

    <button type="submit">Se connecter</button>

</form>

</body>
</html>