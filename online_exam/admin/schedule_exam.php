<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

/* ================= FORM PROCESSING ================= */
if (isset($_POST['schedule_exam'])) {
    $name = $_POST['exam_name'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $start_time = $_POST['start_time'];
    $duration = (int)$_POST['duration'];

    // Secure Prepared Statement
    $stmt = $conn->prepare("INSERT INTO exams (exam_name, start_date, end_date, start_time, duration, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("ssssi", $name, $start_date, $end_date, $start_time, $duration);
    
    if ($stmt->execute()) {
        $exam_id = $conn->insert_id;
        $_SESSION['toast_msg'] = "Exam shell initialized successfully.";
        $_SESSION['toast_type'] = "success";
        header("Location: manage_questions.php?exam_id=$exam_id");
        exit;
    } else {
        $error = "System Error: Unable to initialize session.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initialize Exam | JSS Portal</title>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059; 
            --bg: #f0f2f5; 
            --sidebar-width: 260px; 
        }
        
        body { font-family: 'Outfit', sans-serif; background: var(--bg); margin: 0; color: #1e293b; overflow-x: hidden; }

        /* --- SIDEBAR OVERRIDE --- */
        .sidebar {
            position: fixed; top: 0; left: 0; height: 100vh; width: var(--sidebar-width);
            background: var(--primary); z-index: 1100; transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* --- TOP NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: rgba(255,255,255,0.9); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.08); display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; z-index: 1000; transition: 0.3s ease;
        }

        .main { padding: 110px 40px 40px 40px; margin-left: var(--sidebar-width); transition: 0.3s; }

        /* --- MOBILE TOGGLE --- */
        .mobile-toggle {
            display: none; background: var(--primary); color: white; border: none;
            width: 40px; height: 40px; border-radius: 12px; cursor: pointer;
            align-items: center; justify-content: center; font-size: 18px;
        }

        /* --- FORM ARCHITECTURE --- */
        .form-card {
            max-width: 850px; background: white; border-radius: 24px; padding: 45px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.02);
        }

        .section-header {
            display: flex; align-items: center; gap: 15px; margin: 35px 0 25px 0;
            color: var(--accent); font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;
        }
        .section-header:first-of-type { margin-top: 0; }
        .section-header::after { content: ""; flex: 1; height: 1px; background: #f1f5f9; }

        .form-group { margin-bottom: 25px; }
        .form-group label {
            display: flex; align-items: center; gap: 10px; font-size: 11px;
            font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 12px;
        }

        .form-control {
            width: 100%; padding: 14px 18px; border: 1px solid #e2e8f0;
            border-radius: 14px; font-family: inherit; font-size: 15px; color: var(--primary);
            background: #fcfcfd; transition: all 0.3s ease; box-sizing: border-box;
        }
        .form-control:focus {
            border-color: var(--primary); outline: none; background: #fff;
            box-shadow: 0 0 0 4px rgba(26, 60, 109, 0.05);
        }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }

        .btn-submit {
            background: var(--primary); color: white; border: none; padding: 18px;
            border-radius: 16px; font-weight: 700; font-size: 16px; cursor: pointer;
            width: 100%; display: flex; align-items: center; justify-content: center;
            gap: 15px; transition: 0.3s; margin-top: 20px;
        }
        .btn-submit:hover { 
            background: #122b50; 
            transform: translateY(-2px); 
            box-shadow: 0 8px 20px rgba(26, 60, 109, 0.2); 
        }

        .step-indicator { font-size: 12px; color: #94a3b8; font-weight: 600; display: block; margin-bottom: 5px; }

        @media (max-width: 992px) {
            .mobile-toggle { display: flex; }
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar { left: -var(--sidebar-width); }
            .sidebar.active { left: 0; box-shadow: 20px 0 50px rgba(0,0,0,0.2); }
            .grid-2 { grid-template-columns: 1fr; gap: 0; }
            .nav-date { display: none; }
        }
    </style>
</head>
<body>

<?php include '../includes/sidebar_admin.php'; ?>

<header class="top-navbar">
    <div style="display: flex; align-items: center; gap: 15px;">
        <button class="mobile-toggle" id="menuBtn">
            <i class="fas fa-bars"></i>
        </button>
        <div style="font-size: 13px; color: #64748b; font-weight: 500;">
            Exams / <span style="color: var(--primary); font-weight: 700;">Initialize New Session</span>
        </div>
    </div>
    <div class="nav-date" style="font-size: 14px; font-weight: 600; color: var(--primary);">
        <i class="far fa-calendar-alt me-2"></i> <?= date('d M Y') ?>
    </div>
</header>

<div class="main">
    <div style="margin-bottom: 40px;">
        <span class="step-indicator">Step 01 / Phase Configuration</span>
        <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 28px;">New Examination Session</h1>
        <p style="color: #64748b; margin-top: 5px;">Configure the shell and portal accessibility for this assessment.</p>
    </div>

    <?php if(isset($error)): ?>
        <div style="background: #fef2f2; color: #991b1b; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-size: 14px; border: 1px solid #fee2e2;">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="post">
            <div class="section-header">Primary Identification</div>
            
            <div class="form-group">
                <label><i class="fas fa-pen-fancy"></i> Academic Title</label>
                <input type="text" name="exam_name" class="form-control" placeholder="e.g., Advanced Calculus - Midterm 2026" required>
            </div>

            <div class="section-header">Scheduling & Constraints</div>

            <div class="grid-2">
                <div class="form-group">
                    <label><i class="far fa-calendar-check"></i> Portal Opening Date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>

                <div class="form-group">
                    <label><i class="far fa-calendar-times"></i> Portal Closing Date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label><i class="far fa-clock"></i> Commencement Time</label>
                    <input type="time" name="start_time" class="form-control" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-hourglass-start"></i> Allotted Minutes</label>
                    <input type="number" name="duration" class="form-control" placeholder="60" min="1" required>
                </div>
            </div>

            <button type="submit" name="schedule_exam" class="btn-submit">
                <span>Proceed to Questionnaire</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>
    </div>
</div>

<script>
    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.querySelector('.sidebar');

    menuBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('active');
        const icon = menuBtn.querySelector('i');
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-times');
    });

    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 992 && sidebar.classList.contains('active')) {
            if (!sidebar.contains(e.target) && !menuBtn.contains(e.target)) {
                sidebar.classList.remove('active');
                menuBtn.querySelector('i').classList.replace('fa-times', 'fa-bars');
            }
        }
    });
</script>

</body>
</html>