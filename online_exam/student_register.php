<?php
session_start();
include 'includes/db.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $regno = strtoupper(trim($_POST['register_number']));
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $plain_password = $_POST['password'];

    if (empty($regno) || empty($name) || empty($email) || empty($plain_password)) {
        $error = "All security fields are required for enrollment.";
    } else {
        // 2026 Security: Check for existing registry using Prepared Statements
        $stmt = $conn->prepare("SELECT student_id FROM students WHERE LOWER(register_number) = LOWER(?) OR email = ?");
        $stmt->bind_param("ss", $regno, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Identity conflict: Register number or Email already exists in the grid.";
        } else {
            // Secure Hashing (BCRYPT)
            $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
            
            $insert = $conn->prepare("INSERT INTO students (register_number, name, email, password) VALUES (?, ?, ?, ?)");
            $insert->bind_param("ssss", $regno, $name, $email, $hashed_password);
            
            if ($insert->execute()) {
                $success = "Registry entry created successfully. You may now authorize your session.";
            } else {
                $error = "System Error: Unable to write to the academic database.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollment | NexExam Intelligence Portal</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --bg-deep: #020408;
            --accent-gold: #c0a062;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-dim: #94a3b8;
        }

        body {
            margin: 0; height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: var(--bg-deep);
            font-family: 'Outfit', sans-serif;
            overflow: hidden; position: relative;
            color: white;
        }

        /* --- AMBIENT BACKGROUND --- */
        .ambient-bg {
            position: absolute; width: 100%; height: 100%; z-index: 1;
            background: radial-gradient(circle at 80% 20%, rgba(192, 160, 98, 0.05) 0%, transparent 40%),
                        radial-gradient(circle at 20% 80%, rgba(0, 210, 255, 0.03) 0%, transparent 40%);
        }

        .signup-card {
            width: 100%; max-width: 420px;
            background: var(--glass);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            padding: 50px 40px;
            border-radius: 35px;
            box-shadow: 0 40px 100px rgba(0,0,0,0.6);
            border: 1px solid var(--glass-border);
            z-index: 10;
            position: relative;
        }

        .signup-card::after {
            content: ''; position: absolute; top: 0; left: 50%; transform: translateX(-50%);
            width: 80px; height: 3px; background: var(--accent-gold); border-radius: 0 0 10px 10px;
        }

        h3 { 
            font-family: 'Playfair Display', serif; 
            text-align: center; 
            font-size: 2rem; 
            margin: 0 0 10px 0; 
        }
        
        .subtitle {
            text-align: center; color: var(--text-dim);
            font-size: 0.7rem; letter-spacing: 3px;
            text-transform: uppercase; margin-bottom: 35px;
        }

        .input-group { position: relative; margin-bottom: 18px; }
        .input-group label { 
            display: block; font-size: 11px; text-transform: uppercase; 
            letter-spacing: 1px; color: var(--accent-gold); margin-bottom: 8px;
            font-weight: 600;
        }

        .input-group i { 
            position: absolute; left: 18px; bottom: 15px; 
            color: var(--text-dim); opacity: 0.5; font-size: 0.9rem;
        }

        input {
            width: 100%; padding: 14px 15px 14px 48px;
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--glass-border);
            border-radius: 14px; color: white; box-sizing: border-box;
            transition: 0.3s; font-family: 'Outfit', sans-serif;
        }

        input:focus { outline: none; border-color: var(--accent-gold); background: rgba(255,255,255,0.05); }

        .btn-enroll {
            width: 100%; padding: 16px; background: var(--accent-gold);
            border: none; color: var(--bg-deep); border-radius: 14px;
            font-weight: 800; cursor: pointer; margin-top: 15px; 
            letter-spacing: 1px; transition: 0.3s;
        }

        .btn-enroll:hover { 
            background: #fff; transform: translateY(-3px); 
            box-shadow: 0 15px 30px rgba(0,0,0,0.3); 
        }

        .login-link { 
            text-align: center; margin-top: 30px; 
            font-size: 0.85rem; color: var(--text-dim); 
            padding-top: 20px; border-top: 1px solid var(--glass-border);
        }
        .login-link a { color: white; text-decoration: none; font-weight: 600; border-bottom: 1px solid var(--accent-gold); }
        
        /* SweetAlert Theming */
        .swal2-popup { font-family: 'Outfit', sans-serif !important; border-radius: 25px !important; }
    </style>
</head>
<body>

    <div class="ambient-bg"></div>

    <div class="signup-card">
        <h3>Enrollment</h3>
        <div class="subtitle">Candidate Registration</div>

        <form method="post" autocomplete="off">
            <div class="input-group">
                <label>Institutional ID</label>
                <i class="fas fa-fingerprint"></i>
                <input type="text" name="register_number" placeholder="REG-2026-XXXX" required>
            </div>

            <div class="input-group">
                <label>Legal Name</label>
                <i class="fas fa-user-circle"></i>
                <input type="text" name="name" placeholder="Enter Full Name" required>
            </div>

            <div class="input-group">
                <label>Intelligence Mail</label>
                <i class="fas fa-at"></i>
                <input type="email" name="email" placeholder="name@institution.edu" required>
            </div>

            <div class="input-group">
                <label>Secure Passkey</label>
                <i class="fas fa-shield-alt"></i>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-enroll">INITIALIZE ENROLLMENT</button>
        </form>

        <div class="login-link">
            Already in the registry? <a href="student_login.php">Authorize Login</a>
        </div>
    </div>

<script>
<?php if ($error): ?>
    Swal.fire({
        title: 'Registry Denial',
        text: '<?= $error ?>',
        icon: 'error',
        background: '#111827',
        color: '#fff',
        confirmButtonColor: '#c0a062'
    });
<?php endif; ?>

<?php if ($success): ?>
    Swal.fire({
        title: 'Entry Confirmed',
        text: '<?= $success ?>',
        icon: 'success',
        background: '#111827',
        color: '#fff',
        confirmButtonColor: '#c0a062'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'student_login.php';
        }
    });
<?php endif; ?>
</script>

</body>
</html>