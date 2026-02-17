<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['student']) || $_SESSION['student'] !== true) {
    header("Location: ../student_login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
$student_email = $_SESSION['student_email']; 
$loginTime = date('H:i A');
$message = "";
$status = ""; 

/* ================= FETCH STUDENT DATA ================= */
$query = "SELECT name, email, register_number, profile_image FROM students WHERE student_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

/* ================= UPDATE PROFILE LOGIC ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $update_query = "UPDATE students SET name = ?, password = ? WHERE student_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssi", $name, $password, $student_id);
    } else {
        $update_query = "UPDATE students SET name = ? WHERE student_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("si", $name, $student_id);
    }

    if ($update_stmt->execute()) {
        $message = "Your academic profile has been successfully updated.";
        $status = "success";
        $_SESSION['student_name'] = $name;
        $student['name'] = $name; 
    } else {
        $message = "An error occurred while saving your profile.";
        $status = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings | JSS Academy</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #111827;
            --accent: #c5a059;
            --bg: #f8fafc;
            --border: #e2e8f0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg);
            color: #1e293b;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
        }

        /* --- DASHBOARD HEADER --- */
        .dash-header {
            background: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .main-content { 
            margin-left: 280px; 
            padding: 50px; 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
        }

        h2 { font-family: 'Playfair Display', serif; font-size: 2.5rem; color: var(--primary); }
        .section-tag {
            color: var(--accent);
            font-size: 0.75rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-weight: 800;
        }

        /* --- SETTINGS CARD --- */
        .settings-card {
            max-width: 850px;
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            margin-top: 30px;
        }

        .profile-hero {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #f1f5f9;
        }

        .avatar-img {
            width: 100px; height: 100px;
            border-radius: 20px;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .form-label-sm {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #94a3b8;
            margin-bottom: 10px;
            display: block;
        }

        .input-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
            color: var(--primary);
            font-weight: 500;
            transition: 0.3s;
        }

        .input-box:focus {
            background: white;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(197, 160, 89, 0.1);
            outline: none;
        }

        .btn-save {
            background: var(--primary);
            color: var(--accent);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            border: none;
            border-radius: 12px;
            padding: 16px 40px;
            transition: 0.3s;
        }

        .btn-save:hover {
            background: var(--accent);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(197, 160, 89, 0.2);
        }

        /* --- MOBILE SIDEBAR UTILS --- */
        #sidebarOverlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(4px);
            z-index: 1050;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 25px; }
            #sidebarOverlay.active { display: block; }
            .profile-hero { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>

<div id="sidebarOverlay"></div>

<div class="dash-header">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-dark d-lg-none" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h6 class="mb-0 fw-bold">Identity Settings</h6>
    </div>
    <div class="user-meta d-flex gap-3">
        <div class="badge bg-light text-muted border py-2 px-3 d-none d-md-block">
            <i class="far fa-clock me-2 text-warning"></i><?= $loginTime ?>
        </div>
    </div>
</div>

<?php include '../includes/sidebar_student.php'; ?>

<div class="main-content">
    <span class="section-tag">Academic Profile</span>
    <h2 class="mt-2">Personal Registry</h2>

    <div class="settings-card">
        <?php if ($message): ?>
            <div class="alert alert-<?= $status === 'success' ? 'success' : 'danger' ?> border-0 rounded-4 p-3 mb-4">
                <i class="fas <?= $status === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="profile-hero">
            <div class="position-relative">
                <img src="../assets/images/<?= htmlspecialchars($student['profile_image'] ?? 'student.png') ?>" 
                     class="avatar-img" alt="Profile">
            </div>
            <div>
                <h4 class="fw-bold mb-1"><?= htmlspecialchars($student['name']) ?></h4>
                <p class="text-muted mb-0 small">Registry No: <span class="fw-bold text-dark"><?= htmlspecialchars($student['register_number']) ?></span></p>
            </div>
        </div>

        <form method="post" class="row g-4">
            <div class="col-md-6">
                <label class="form-label-sm">Institutional Email</label>
                <input type="email" class="input-box w-100" value="<?= htmlspecialchars($student['email']) ?>" readonly style="background: #f1f5f9; cursor: not-allowed;">
            </div>
            
            <div class="col-md-6">
                <label class="form-label-sm">Official Name</label>
                <input type="text" name="name" class="input-box w-100" value="<?= htmlspecialchars($student['name']) ?>" required>
            </div>

            <div class="col-12">
                <label class="form-label-sm">Update Security Phrase</label>
                <div class="position-relative">
                    <i class="fas fa-shield-alt position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="password" name="password" class="input-box w-100 ps-5" placeholder="Leave blank to maintain current password">
                </div>
            </div>

            <div class="col-12 text-end mt-5">
                <button type="submit" class="btn-save">
                    Authorize Profile Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // --- SIDEBAR HANDLER ---
    const mobileToggle = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function toggleMenu() {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    if(mobileToggle) mobileToggle.addEventListener('click', toggleMenu);
    overlay.addEventListener('click', toggleMenu);
</script>

</body>
</html>