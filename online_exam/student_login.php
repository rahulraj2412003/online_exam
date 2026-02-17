<?php
session_start();
include 'includes/db.php';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $regno = strtolower(trim($_POST['register_number']));
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT student_id, name, email, password FROM students WHERE LOWER(register_number) = ? LIMIT 1");
    $stmt->bind_param("s", $regno);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $student = $result->fetch_assoc();
        if (password_verify($password, $student['password'])) {
            $_SESSION['student'] = true;
            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['student_name'] = $student['name'];
            $_SESSION['student_email'] = $student['email'];
            header("Location: student/dashboard.php");
            exit;
        } else {
            $error = "Authentication failed: Invalid credentials.";
        }
    } else {
        $error = "Registry Error: Student ID not recognized.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Candidate Authorization | PBS Portal</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-deep: #020408;
            --accent-gold: #c0a062;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-dim: #94a3b8;
        }

        /* --- BASE MOBILE-FIRST STYLES --- */
        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg-deep); 
            margin: 0; 
            display: flex; 
            flex-direction: column;
            align-items: center;
            justify-content: flex-start; /* Better for mobile scrolling */
            min-height: 100vh;
            padding: 40px 20px;
            overflow-x: hidden;
            position: relative;
            box-sizing: border-box;
        }

        .ambient-bg {
            position: fixed; width: 100%; height: 100%; z-index: 1; top: 0; left: 0;
            background: radial-gradient(circle at 10% 10%, rgba(192, 160, 98, 0.08) 0%, transparent 40%),
                        radial-gradient(circle at 90% 90%, rgba(0, 210, 255, 0.05) 0%, transparent 40%);
        }

        .login-card { 
            background: var(--glass);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            padding: 40px 25px; 
            border-radius: 30px; 
            width: 100%;
            max-width: 400px; 
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.6);
            border: 1px solid var(--glass-border);
            position: relative;
            z-index: 10;
        }

        /* Gold bar header */
        .login-card::before {
            content: '';
            position: absolute; top: 0; left: 50%; transform: translateX(-50%);
            width: 80px; height: 3px;
            background: var(--accent-gold);
            border-radius: 0 0 10px 10px;
        }

        .brand-icon { text-align: center; margin-bottom: 30px; }
        .brand-icon i { font-size: 2.2rem; color: var(--accent-gold); }

        h2 { 
            font-family: 'Playfair Display', serif;
            color: white; font-size: 1.6rem;
            text-align: center; margin: 10px 0 5px 0;
        }

        .subtitle {
            text-align: center; color: var(--text-dim);
            font-size: 0.65rem; letter-spacing: 3px;
            text-transform: uppercase; margin-bottom: 30px;
        }

        .input-group { position: relative; margin-bottom: 18px; }
        .input-group i {
            position: absolute; left: 18px; top: 50%;
            transform: translateY(-50%); color: var(--accent-gold);
            opacity: 0.6; font-size: 0.85rem;
        }

        input { 
            width: 100%; padding: 15px 15px 15px 50px; 
            background: rgba(255, 255, 255, 0.02); 
            border: 1px solid var(--glass-border); border-radius: 14px; 
            color: white; font-family: 'Outfit'; font-size: 16px; /* 16px prevents iOS zoom on focus */
            box-sizing: border-box; transition: 0.3s;
        }

        input:focus { outline: none; border-color: var(--accent-gold); background: rgba(255,255,255,0.05); }

        .btn-authorize { 
            width: 100%; padding: 16px; background: var(--accent-gold); 
            color: var(--bg-deep); border: none; border-radius: 14px; 
            cursor: pointer; font-weight: 800; font-size: 0.8rem;
            letter-spacing: 2px; text-transform: uppercase; transition: 0.3s;
        }

        .error-box { 
            background: rgba(239, 68, 68, 0.1); color: #f87171; 
            font-size: 0.75rem; text-align: center; padding: 12px;
            border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .footer-links {
            margin-top: 30px; text-align: center;
            border-top: 1px solid var(--glass-border); padding-top: 20px;
        }

        .signup-prompt { color: var(--text-dim); font-size: 0.8rem; margin-bottom: 15px; display: block; }
        .signup-prompt a { color: white; text-decoration: none; font-weight: 600; border-bottom: 1px solid var(--accent-gold); }

        .back-nav { color: var(--text-dim); text-decoration: none; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; }

        /* --- LAPTOP ENHANCEMENTS (min-width: 992px) --- */
        @media (min-width: 992px) {
            body { justify-content: center; padding: 0; overflow: hidden; }
            .login-card { padding: 55px 45px; border-radius: 35px; }
            .brand-icon i { font-size: 2.5rem; }
            h2 { font-size: 1.8rem; }
            .btn-authorize:hover { background: #fff; transform: translateY(-3px); box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4); }
        }
    </style>
</head>
<body>

    <div class="ambient-bg"></div>

    <div class="login-card">
        <div class="brand-icon">
            <i class="fas fa-user-astronaut"></i>
            <h2>Student Login</h2>
            <div class="subtitle">NexExam Intelligence</div>
        </div>

        <?php if ($error): ?>
            <div class="error-box">
                <i class="fas fa-shield-virus"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="post" autocomplete="off">
            <div class="input-group">
                <i class="fas fa-fingerprint"></i>
                <input type="text" name="register_number" placeholder="Register Number" required>
            </div>

            <div class="input-group">
                <i class="fas fa-key"></i>
                <input type="password" name="password" placeholder="Access Password" required>
            </div>

            <button type="submit" class="btn-authorize">Initialize Session</button>
        </form>

        <div class="footer-links">
            <span class="signup-prompt">New to the platform? <a href="student_register.php">Create Account</a></span>
            <a href="index.php" class="back-nav">
                <i class="fas fa-chevron-left"></i> Global Gateway
            </a>
        </div>
    </div>

</body>
</html>