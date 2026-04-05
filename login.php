<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

require 'config.php';

// Variables
$error = "";
$success = "";
$redirectTo = $_GET['redirect'] ?? '';

// Redirection si déjà connecté
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

// LOGIN
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
	    $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $error = "Email ou mot de passe incorrect";
        }
    } else {
        $error = "Veuillez remplir tous les champs";
    }
}

// fonction escape
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Club Connect</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.login-page {
            margin: 0;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(67, 97, 238, 0.18), transparent 32%),
                radial-gradient(circle at bottom right, rgba(59, 130, 246, 0.18), transparent 28%),
                linear-gradient(135deg, #f8fafc 0%, #eef2ff 45%, #f8fafc 100%);
            color: #1e293b;
        }
        .login-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(320px, 1.05fr) minmax(430px, 0.95fr);
            gap: 28px;
            padding: 28px;
        }
        .login-brand-panel {
            position: relative;
            overflow: hidden;
            border-radius: 32px;
            padding: 42px;
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            color: #fff;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-logo-stage {
            width: min(100%, 640px);
            padding: 34px;
            border-radius: 30px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(10px);
            text-align: center;
        }
        .brand-logo-shell {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 28px;
            padding: 26px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
        }
        .brand-logo-shell img {
            display: block;
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
            object-fit: contain;
        }
        .brand-logo-caption {
            margin-top: 22px;
            color: #e2e8f0;
        }
        .brand-logo-caption strong {
            display: block;
            margin-bottom: 8px;
            font-size: 1.15rem;
            color: #ffffff;
        }
        .brand-logo-caption span {
            display: block;
            font-size: 0.96rem;
            line-height: 1.6;
            color: #cbd5e1;
        }
        .login-panel {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 560px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 30px;
            box-shadow: 0 22px 55px rgba(15, 23, 42, 0.12);
            overflow: hidden;
            backdrop-filter: blur(12px);
        }
        .login-card-header {
            padding: 28px 30px 22px;
            background: linear-gradient(180deg, rgba(67, 97, 238, 0.07) 0%, rgba(67, 97, 238, 0) 100%);
            border-bottom: 1px solid #eef2ff;
        }
        .login-card-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 999px;
            background: #eef2ff;
            color: #4361ee;
            font-size: 0.82rem;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .login-card-body {
	 padding: 30px;
	max-height: 80vh;
    	overflow-y: auto;
	 }
        .message-box {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            margin-bottom: 22px;
            border-radius: 18px;
            font-size: 0.95rem;
        }
        .message-box.error {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.16);
            color: #b91c1c;
        }
        .message-box.success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.18);
            color: #166534;
        }
        .form-grid { display: grid; gap: 20px; }
        .field-label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-size: 0.92rem;
            font-weight: 700;
        }
        .input-group { position: relative; }
        .input-group i {
            position: absolute;
            top: 50%;
            left: 18px;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 0.95rem;
        }
        .input-group input {
            width: 100%;
            height: 58px;
            padding: 0 18px 0 50px;
            border: 1px solid #dbe3f1;
            border-radius: 18px;
            background: #fff;
            color: #0f172a;
            font-size: 0.98rem;
        }
        .btn-login {
            width: 100%;
            height: 58px;
            border: none;
            border-radius: 18px;
            background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
            color: #fff;
            font-size: 1rem;
            font-weight: 700;
            box-shadow: 0 16px 30px rgba(67, 97, 238, 0.28);
        }
        .login-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 24px;
            padding-top: 22px;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 0.92rem;
            flex-wrap: wrap;
        }
        .login-footer a {
            color: #4361ee;
            text-decoration: none;
            font-weight: 700;
        }
        @media (max-width: 1080px) {
            .login-shell { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .login-shell { padding: 16px; gap: 18px; }
            .login-brand-panel, .login-card-header, .login-card-body { padding-left: 20px; padding-right: 20px; }
            .login-card, .login-brand-panel { border-radius: 24px; }
            .brand-logo-stage, .brand-logo-shell { padding: 18px; }
        }
    </style>
</head>
<body class="login-page">
    <div class="login-shell">
        <section class="login-brand-panel">
            <div class="brand-logo-stage">
                <div class="brand-logo-shell">
                    <img src="CLUBY.png" alt="Logo Cluby">
                </div>
                <div class="brand-logo-caption">
                    <strong>Bienvenue sur votre espace Cluby.tn</strong>
                    <span>Connectez-vous pour acceder a votre plateforme.</span>
                </div>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <div class="login-card-header">
                    <div class="login-card-badge"><i class="fas fa-lock"></i>Espace securise</div>
                    <h1 style="margin: 0 0 10px; font-size: 2rem; text-align: center;">Connexion</h1>
                </div>

                <div class="login-card-body">
                    <?php if ($error): ?>
                        <div class="message-box error"><i class="fas fa-exclamation-circle"></i><span><?= e($error) ?></span></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="message-box success"><i class="fas fa-circle-check"></i><span><?= e($success) ?></span></div>
                    <?php endif; ?>

			<form action="login.php" method="POST">
                        <input type="hidden" name="redirect_to" value="<?= e($redirectTo) ?>">
                        <div class="form-grid">
                            <div>
                                <label class="field-label" for="email">Adresse email</label>
                                <div class="input-group">
                                    <i class="fas fa-envelope"></i>
                                    <input type="email" id="email" name="email" placeholder="Email professionnel" required autofocus>
                                </div>
                            </div>
                            <div>
                                <label class="field-label" for="password">Mot de passe</label>
                                <div class="input-group">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" id="password" name="password" placeholder="Mot de passe" required>
                                </div>
                            </div>
                            <button type="submit" name="login" class="btn-login">S'identifier</button>
                        </div>
                    </form>

                    <div class="login-footer">
                        <span>Vous n'avez pas encore de compte ? <a href="register.php<?= $redirectTo !== '' ? '?redirect=' . urlencode($redirectTo) : '' ?>">Inscription</a></span>
                        <a href="index.php"><i class="fas fa-arrow-right"></i> Retour au site</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>
 <script>
// Masquer le loader après chargement
        window.addEventListener('load', () => {
            const loader = document.getElementById('loader');
            loader.style.opacity = '0';
            setTimeout(() => loader.style.visibility = 'hidden', 500);
        });
</script>
</html>
