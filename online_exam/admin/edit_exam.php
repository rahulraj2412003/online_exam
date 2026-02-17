<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$exam_id = $_GET['exam_id'] ?? null;
if (!$exam_id) {
    header("Location: exams.php");
    exit;
}

/* FETCH EXAM */
$examQ = mysqli_query($conn, "SELECT * FROM exams WHERE exam_id='$exam_id'");
$exam = mysqli_fetch_assoc($examQ);
if (!$exam) {
    die("Exam not found");
}

/* CHECK ATTEMPTS */
$attemptQ = mysqli_query($conn, "SELECT COUNT(*) AS c FROM results WHERE exam_id='$exam_id'");
$attempts = mysqli_fetch_assoc($attemptQ)['c'];
$locked = ($attempts > 0);

/* UPDATE LOGIC */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {
    $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date   = mysqli_real_escape_string($conn, $_POST['end_date']);
    $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
    $duration   = (int)$_POST['duration'];
    $status     = mysqli_real_escape_string($conn, $_POST['status']);

    $update = "UPDATE exams SET 
               start_date='$start_date', 
               end_date='$end_date', 
               start_time='$start_time', 
               duration='$duration', 
               status='$status' 
               WHERE exam_id='$exam_id'";

    if (mysqli_query($conn, $update)) {
        $_SESSION['update_success'] = true;
        header("Location: exams.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Schedule | JSS Academic</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059;
            --bg: #f0f2f5;
            --glass: rgba(255, 255, 255, 0.9);
            --sidebar-width: 260px;
        }
        
        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg); 
            background-image: radial-gradient(#d1d5db 1px, transparent 1px);
            background-size: 30px 30px;
            margin: 0; color: #1e293b; overflow-x: hidden;
        }

        /* --- UNIFIED NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: var(--glass); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.08);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; z-index: 1000; transition: 0.3s ease;
        }

        .main { 
            padding: 110px 40px 40px 40px; 
            margin-left: var(--sidebar-width); 
            transition: 0.3s ease; 
        }

        .sidebar-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.4); z-index: 1040;
            display: none; opacity: 0; transition: 0.3s;
        }

        /* --- EDIT CARD & FORM --- */
        .edit-card { 
            background: white; border-radius: 24px; padding: 40px; 
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.02); 
            max-width: 850px; margin: 0 auto;
        }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .full-width { grid-column: span 2; }
        
        label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #94a3b8; margin-bottom: 10px; letter-spacing: 1px; }
        
        input, select { 
            width: 100%; padding: 14px 18px; border: 1px solid #e2e8f0; 
            border-radius: 14px; font-family: inherit; transition: 0.3s; font-size: 14px;
            box-sizing: border-box; background: #fcfcfd;
        }
        input:focus, select:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 4px rgba(26, 60, 109, 0.05); background: #fff; }
        input:disabled, select:disabled { background-color: #f1f5f9; cursor: not-allowed; color: #94a3b8; border-color: #e2e8f0; }

        /* --- NOTIFICATIONS --- */
        .lock-banner { 
            background: #fef2f2; border: 1px solid #fee2e2; padding: 20px 25px; 
            border-radius: 20px; margin-bottom: 30px; display: flex; 
            align-items: center; justify-content: space-between; max-width: 850px;
            margin-left: auto; margin-right: auto; gap: 20px;
        }

        .btn-save { 
            background: var(--primary); color: white; padding: 16px 30px; 
            border-radius: 14px; border: none; font-weight: 700; cursor: pointer; 
            transition: 0.3s; width: 100%; margin-top: 10px; font-size: 15px;
            box-shadow: 0 4px 6px -1px rgba(26, 60, 109, 0.1);
        }
        .btn-save:hover { background: #122b50; transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(26, 60, 109, 0.2); }

        .republish-mini-btn {
            background: #dc2626; color: white; padding: 12px 20px; 
            border-radius: 12px; text-decoration: none; font-size: 13px; 
            font-weight: 700; transition: 0.2s; white-space: nowrap;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .republish-mini-btn:hover { background: #b91c1c; transform: scale(1.02); }

        /* --- RESPONSIVE --- */
        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .form-grid { grid-template-columns: 1fr; gap: 15px; }
            .full-width { grid-column: span 1; }
            .lock-banner { flex-direction: column; text-align: center; }
            .republish-mini-btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="overlay"></div>

<header class="top-navbar">
    <div style="display: flex; align-items: center; gap: 15px;">
        <div id="menuToggle" style="cursor: pointer; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; border-radius: 10px;">
            <i class="fas fa-bars" style="color: var(--primary);"></i>
        </div>
        <div style="font-size: 13px; color: #64748b; font-weight: 500;">
            Exams / <span style="color: var(--primary); font-weight: 700;">Edit Schedule</span>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="exams.php" style="text-decoration: none; color: #64748b; font-size: 14px; font-weight: 600;">
            <i class="fas fa-times me-1"></i> Cancel
        </a>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        
        <?php if ($locked): ?>
        <div class="lock-banner">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div style="width: 50px; height: 50px; background: #fff; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #dc2626; font-size: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
                    <i class="fas fa-lock"></i>
                </div>
                <div style="text-align: left;">
                    <strong style="color: #991b1b; font-size: 16px;">Schedule is Locked</strong>
                    <p style="margin: 3px 0 0 0; font-size: 13px; color: #b91c1c; opacity: 0.8;">
                        Attempts exist. To modify core settings, please initiate version control.
                    </p>
                </div>
            </div>
            <a href="exam_republish.php?exam_id=<?= $exam_id ?>" class="republish-mini-btn">
                <i class="fas fa-copy"></i> Start New Version
            </a>
        </div>
        <?php endif; ?>

        <div class="edit-card">
            <div style="text-align: center; margin-bottom: 35px;">
                <span style="background: #f1f5f9; color: var(--primary); padding: 6px 14px; border-radius: 8px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                    Module Configuration
                </span>
                <h2 style="font-family: 'Merriweather'; color: var(--primary); margin: 15px 0 5px 0; font-size: 28px;">
                    <?= htmlspecialchars($exam['exam_name']) ?>
                </h2>
                <p style="color: #94a3b8; font-size: 14px;">Adjust availability windows and session parameters.</p>
            </div>

            <form method="post">
                <div class="form-grid">
                    <div>
                        <label><i class="far fa-calendar-alt me-2"></i> Start Date</label>
                        <input type="date" name="start_date" value="<?= $exam['start_date'] ?>" <?= $locked?'disabled':'' ?> required>
                    </div>
                    <div>
                        <label><i class="far fa-calendar-check me-2"></i> End Date</label>
                        <input type="date" name="end_date" value="<?= $exam['end_date'] ?>" <?= $locked?'disabled':'' ?> required>
                    </div>
                    <div>
                        <label><i class="far fa-clock me-2"></i> Activation Time</label>
                        <input type="time" name="start_time" value="<?= $exam['start_time'] ?>" <?= $locked?'disabled':'' ?> required>
                    </div>
                    <div>
                        <label><i class="fas fa-hourglass-half me-2"></i> Duration (Minutes)</label>
                        <input type="number" name="duration" value="<?= $exam['duration'] ?>" <?= $locked?'disabled':'' ?> required>
                    </div>
                    <div class="full-width">
                        <label><i class="fas fa-eye me-2"></i> Portal Visibility</label>
                        <select name="status" <?= $locked?'disabled':'' ?>>
                            <option value="active" <?= $exam['status']=='active'?'selected':'' ?>>Active - Visible to all students</option>
                            <option value="inactive" <?= $exam['status']=='inactive'?'selected':'' ?>>Inactive - Hidden from student view</option>
                        </select>
                    </div>
                </div>

                <?php if (!$locked): ?>
                    <button type="submit" class="btn-save">
                        <i class="fas fa-check-circle me-2"></i> Save Schedule Changes
                    </button>
                <?php else: ?>
                    <div style="margin-top: 30px; padding: 20px; border-radius: 15px; background: #f8fafc; border: 1px dashed #e2e8f0; text-align: center; color: #64748b; font-size: 13px;">
                        <i class="fas fa-info-circle me-1"></i> Editing is disabled because students have already completed this exam.
                    </div>
                <?php endif; ?>
                
                <div style="text-align: center; margin-top: 25px;">
                    <a href="exams.php" style="color: #94a3b8; font-size: 13px; text-decoration: none; font-weight: 600; transition: 0.2s;">
                        <i class="fas fa-arrow-left me-1"></i> Back to Exam List
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// --- UNIFIED MENU LOGIC ---
const menuBtn = document.getElementById('menuToggle');
const sidebar = document.querySelector('.sidebar');
const overlay = document.getElementById('overlay');

function toggleSidebar() {
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
}

menuBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    toggleSidebar();
});

overlay.addEventListener('click', toggleSidebar);

window.addEventListener('resize', () => {
    if (window.innerWidth > 992) {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
    }
});
</script>

</body>
</html>