<?php
session_start();
include 'includes/db.php';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Get and clean input
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // 2. Prepare the statement to prevent SQL Injection
    $stmt = $conn->prepare("SELECT admin_id, email, password FROM admin WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        
        // 3. DIRECT COMPARISON (Plain Text)
        // This matches "vijay123" exactly as typed in the database
        if ($password === $admin['password']) {
            $_SESSION['admin'] = true;
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_email'] = $admin['email'];
            
            header("Location: admin/dashboard.php");
            exit;
        } else {
            $error = "Access Denied: Invalid password.";
        }
    } else {
        $error = "Access Denied: Email not found in system.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Console Authorization | NexExam</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-deep: #050810;
            --accent-gold: #c0a062;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-dim: #94a3b8;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg-deep); 
            margin: 0; 
            display: flex; 
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
            overflow: hidden;
            position: relative;
        }

        .mesh-bg {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1;
            background: radial-gradient(at 0% 0%, rgba(192, 160, 98, 0.12) 0px, transparent 50%),
                        radial-gradient(at 100% 100%, rgba(30, 64, 175, 0.08) 0px, transparent 50%);
        }

        .auth-card { 
            background: var(--glass);
            backdrop-filter: blur(30px);
            padding: 40px; 
            border-radius: 30px; 
            width: 100%;
            max-width: 400px; 
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.6);
            border: 1px solid var(--glass-border);
            position: relative;
            z-index: 10;
            text-align: center;
        }

        .brand-header i { font-size: 2.5rem; color: var(--accent-gold); margin-bottom: 15px; }
        h2 { color: white; font-family: 'Playfair Display'; margin-bottom: 5px; }
        .subtitle { color: var(--accent-gold); font-size: 0.7rem; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 30px; }

        .field-wrapper { position: relative; margin-bottom: 20px; }
        .field-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-dim); }

        input { 
            width: 100%; padding: 15px 15px 15px 45px; 
            background: rgba(255, 255, 255, 0.05); 
            border: 1px solid var(--glass-border); border-radius: 12px; 
            color: white; font-size: 16px; box-sizing: border-box;
        }

        input:focus { outline: none; border-color: var(--accent-gold); }

        .btn-auth { 
            width: 100%; padding: 16px; background: var(--accent-gold); 
            color: var(--bg-deep); border: none; border-radius: 12px; 
            cursor: pointer; font-weight: 800; text-transform: uppercase; 
            letter-spacing: 1px; transition: 0.3s;
        }

        .btn-auth:hover { background: white; transform: translateY(-2px); }

        .error-msg { 
            background: rgba(239, 68, 68, 0.1); color: #f87171; 
            font-size: 0.8rem; padding: 12px; border-radius: 10px;
            margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body>

    <div class="mesh-bg"></div>

    <div class="auth-card">
        <div class="brand-header">
            <i class="fas fa-shield-halved"></i>
            <h2>System Admin</h2>
            <div class="subtitle">NexExam Terminal</div>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="field-wrapper">
                <i class="far fa-envelope"></i>
                <input type="email" name="email" placeholder="Email Address" required>
            </div>

            <div class="field-wrapper">
                <i class="fas fa-key"></i>
                <input type="password" name="password" placeholder="Access Password" required>
            </div>

            <button type="submit" class="btn-auth">Initialize Login</button>
        </form>
    </div>

</body>
</html>