<?php
session_start();
include '../includes/db.php';

/* ================= AUTH ================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$exam_id = $_GET['exam_id'] ?? null;
if (!$exam_id) {
    header("Location: exams.php");
    exit;
}

/* FETCH OLD EXAM DATA */
$old_query = mysqli_query($conn, "SELECT * FROM exams WHERE exam_id='$exam_id'");
$old = mysqli_fetch_assoc($old_query);

if (!$old) {
    header("Location: exams.php");
    exit;
}

/* FETCH ATTEMPT COUNT */
$attemptQ = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) c FROM results WHERE exam_id='$exam_id'")
);

/* LOGIC ONLY RUNS ON POST (BUTTON CLICK) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['republish'])) {
    
    $newVersion = (int)$old['version'] + 1;
    $newName = mysqli_real_escape_string($conn, $old['exam_name'] . " (v$newVersion)");

    /* 1. CREATE NEW EXAM ENTRY */
    $insertExam = "INSERT INTO exams 
                   (exam_name, start_date, end_date, start_time, duration, status, version, parent_exam_id)
                   VALUES (
                       '$newName',
                       '{$old['start_date']}',
                       '{$old['end_date']}',
                       '{$old['start_time']}',
                       '{$old['duration']}',
                       'inactive',
                       '$newVersion',
                       '$exam_id'
                   )";
    
    if (mysqli_query($conn, $insertExam)) {
        $new_exam_id = mysqli_insert_id($conn);

        /* 2. COPY QUESTIONS */
        $qs = mysqli_query($conn, "SELECT * FROM exam_questions WHERE exam_id='$exam_id'");
        while ($q = mysqli_fetch_assoc($qs)) {
            $question = mysqli_real_escape_string($conn, $q['question']);
            $oa = mysqli_real_escape_string($conn, $q['option_a']);
            $ob = mysqli_real_escape_string($conn, $q['option_b']);
            $oc = mysqli_real_escape_string($conn, $q['option_c']);
            $od = mysqli_real_escape_string($conn, $q['option_d']);
            $ans = mysqli_real_escape_string($conn, $q['correct_option']);

            mysqli_query($conn, "INSERT INTO exam_questions 
                (exam_id, question, option_a, option_b, option_c, option_d, correct_option)
                VALUES ('$new_exam_id', '$question', '$oa', '$ob', '$oc', '$od', '$ans')");
        }

        /* 3. LOCK OLD EXAM */
        mysqli_query($conn, "UPDATE exams SET status='inactive' WHERE exam_id='$exam_id'");

        header("Location: edit_exam.php?exam_id=$new_exam_id&republished=true");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Republish Exam | JSS Academic</title>
    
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
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .sidebar-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.4); z-index: 1040;
            display: none; opacity: 0; transition: 0.3s;
        }

        /* --- REPUBLISH CARD --- */
        .republish-card {
            width: 100%;
            max-width: 680px;
            background: white;
            border-radius: 28px;
            padding: 45px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05), 0 10px 10px -5px rgba(0,0,0,0.02);
            border: 1px solid rgba(0,0,0,0.03);
            text-align: center;
        }

        .warning-icon-box {
            width: 80px; height: 80px; background: #fff7ed; color: #ea580c;
            border-radius: 20px; display: flex; align-items: center; justify-content: center;
            font-size: 32px; margin: 0 auto 25px auto;
        }

        .info-list {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 25px;
            border-radius: 20px;
            margin: 30px 0;
            text-align: left;
        }

        .info-list li {
            margin-bottom: 15px;
            color: #475569;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        .info-list li i { color: var(--accent); margin-top: 3px; font-size: 16px; }
        .info-list li:last-child { margin-bottom: 0; }
        
        .btn-confirm {
            background: var(--primary);
            color: white;
            padding: 16px 32px;
            border-radius: 14px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Outfit';
            font-size: 15px;
        }
        .btn-confirm:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(26, 60, 109, 0.3); }
        
        .btn-cancel {
            color: #94a3b8;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            margin-left: 20px;
            transition: 0.2s;
        }
        .btn-cancel:hover { color: #1e293b; }

        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .republish-card { padding: 30px; }
            .btn-confirm { width: 100%; }
            .btn-cancel { display: block; margin: 20px 0 0 0; }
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
            Exams / <span style="color: var(--primary); font-weight: 700;">Version Control</span>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 42px; height: 42px; background: #f1f5f9; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
            <i class="fas fa-code-branch"></i>
        </div>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div class="republish-card">
            <div class="warning-icon-box">
                <i class="fas fa-shield-halved"></i>
            </div>
            
            <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0 0 15px 0; font-size: 28px;">Safe Republish</h1>
            
            <p style="color: #64748b; line-height: 1.7; font-size: 15px; max-width: 500px; margin: 0 auto;">
                The exam <strong>"<?= htmlspecialchars($old['exam_name']) ?>"</strong> is locked for editing because 
                <span style="color: var(--primary); font-weight: 700;"><?= $attemptQ['c'] ?> students</span> have already submitted results.
            </p>

            <div class="info-list">
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <li>
                        <i class="fas fa-copy"></i> 
                        <span><strong>Versioning:</strong> Creates <strong>Version <?= $old['version'] + 1 ?></strong> as a fresh editable draft.</span>
                    </li>
                    <li>
                        <i class="fas fa-clone"></i> 
                        <span><strong>Data Integrity:</strong> Clones all questions, options, and settings automatically.</span>
                    </li>
                    <li>
                        <i class="fas fa-lock"></i> 
                        <span><strong>Archiving:</strong> Sets the current version to inactive to prevent split-data submissions.</span>
                    </li>
                    <li>
                        <i class="fas fa-broom"></i> 
                        <span><strong>Clean Slate:</strong> The new version starts with 0 attempts for a fresh testing cycle.</span>
                    </li>
                </ul>
            </div>

            <form method="post">
                <button type="submit" name="republish" class="btn-confirm">
                    <i class="fas fa-rocket me-2"></i> Initialize New Version
                </button>
                <a href="exams.php" class="btn-cancel">Cancel and Return</a>
            </form>
        </div>
        
        <p style="margin-top: 30px; color: #94a3b8; font-size: 12px;">
            <i class="fas fa-info-circle me-1"></i> This process does not delete old student results. They remain accessible via reports.
        </p>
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

// Close sidebar on window resize if open
window.addEventListener('resize', () => {
    if (window.innerWidth > 992) {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
    }
});
</script>

</body>
</html>