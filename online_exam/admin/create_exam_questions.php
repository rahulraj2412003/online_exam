<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$exam_id = $_GET['exam_id'] ?? null;
if (!$exam_id) { header("Location: dashboard.php"); exit; }

// Fetch exam details
$examQ = mysqli_query($conn, "SELECT * FROM exams WHERE exam_id='$exam_id'");
$exam = mysqli_fetch_assoc($examQ);
if (!$exam) { die("Exam not found."); }

$success = false;

// Unified Save Logic
if (isset($_POST['action'])) {
    $question = mysqli_real_escape_string($conn, $_POST['question']);
    $a = mysqli_real_escape_string($conn, $_POST['option_a']);
    $b = mysqli_real_escape_string($conn, $_POST['option_b']);
    $c = mysqli_real_escape_string($conn, $_POST['option_c']);
    $d = mysqli_real_escape_string($conn, $_POST['option_d']);
    $correct = $_POST['correct_option'];

    mysqli_query($conn, "INSERT INTO exam_questions 
        (exam_id, question, option_a, option_b, option_c, option_d, correct_option) 
        VALUES ('$exam_id','$question','$a','$b','$c','$d','$correct')");
    
    if ($_POST['action'] == 'save_and_finish') {
        $_SESSION['success_msg'] = "Final question added. Reviewing exam...";
        header("Location: review_exam.php?exam_id=$exam_id");
        exit;
    } else {
        $success = true; 
    }
}

$countResult = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM exam_questions WHERE exam_id='$exam_id'"));
$questionCount = $countResult['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Question Editor | JSS Academic</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059;
            --bg: #f0f2f5;
            --sidebar-width: 260px;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg); 
            background-image: radial-gradient(#d1d5db 1px, transparent 1px);
            background-size: 30px 30px;
            margin: 0; color: #1e293b;
        }

        /* --- UNIFIED NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: rgba(255,255,255,0.9); backdrop-filter: blur(12px);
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

        /* --- EDITOR LAYOUT --- */
        .editor-grid { display: grid; grid-template-columns: 1fr 320px; gap: 30px; align-items: start; }
        
        .card { 
            background: white; padding: 35px; border-radius: 24px; 
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.02);
        }

        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .kpi-card { 
            background: white; padding: 15px; border-radius: 16px; text-align: center; 
            border: 1px solid rgba(0,0,0,0.03); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
        }
        .kpi-card h4 { margin: 0; color: var(--primary); font-size: 20px; font-weight: 700; }
        .kpi-card span { font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 800; letter-spacing: 1px; }

        .form-label { display: block; margin-bottom: 10px; font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
        
        .custom-input {
            width: 100%; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 14px;
            font-family: inherit; box-sizing: border-box; background: #fcfcfd; transition: 0.3s; font-size: 14px;
        }
        .custom-input:focus { border-color: var(--primary); outline: none; background: #fff; box-shadow: 0 0 0 4px rgba(26,60,109,0.05); }
        
        .option-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        .btn-container { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px; }
        
        .btn-action {
            padding: 16px; border-radius: 14px; font-weight: 700; cursor: pointer; 
            border: none; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 10px; transition: 0.3s;
        }
        .btn-save-another { background: #f1f5f9; color: var(--primary); border: 1px solid #e2e8f0; }
        .btn-save-another:hover { background: #e2e8f0; transform: translateY(-2px); }
        
        .btn-finish { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(26,60,109,0.2); }
        .btn-finish:hover { background: #122b50; transform: translateY(-2px); box-shadow: 0 8px 15px rgba(26,60,109,0.3); }

        /* --- MOBILE --- */
        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .editor-grid { grid-template-columns: 1fr; }
            .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 600px) {
            .option-row, .btn-container { grid-template-columns: 1fr; }
            .kpi-grid { grid-template-columns: 1fr; }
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
            Editor / <span style="color: var(--primary); font-weight: 700;">Question Builder</span>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 15px;">
        <a href="review_exam.php?exam_id=<?= $exam_id ?>" style="text-decoration:none; color: var(--accent); font-weight: 700; font-size: 14px;">
            <i class="fas fa-eye me-1"></i> Preview Mode
        </a>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div style="margin-bottom: 30px;">
            <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 28px;">
                <?= htmlspecialchars($exam['exam_name']) ?>
            </h1>
            <p style="color: #64748b; margin: 5px 0 0 0;">Constructing question pool for assessment module.</p>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card"><span>Total Questions</span><h4><?= $questionCount ?></h4></div>
            <div class="kpi-card"><span>Time Limit</span><h4><?= $exam['duration'] ?> min</h4></div>
            <div class="kpi-card"><span>Status</span><h4><?= strtoupper($exam['status']) ?></h4></div>
            <div class="kpi-card"><span>Date Schedule</span><h4><?= date('d M', strtotime($exam['start_date'])) ?></h4></div>
        </div>

        <div class="editor-grid">
            <div class="card">
                <?php if ($success): ?>
                    <div style="background: #ecfdf5; color: #059669; padding: 15px 20px; border-radius: 14px; margin-bottom: 25px; border: 1px solid #d1fae5; font-size: 14px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-check-circle"></i> <span>Question #<?= $questionCount ?> entry successful. Ready for next.</span>
                    </div>
                <?php endif; ?>

                <form method="post">
                    <div style="margin-bottom: 30px;">
                        <label class="form-label">Question Statement</label>
                        <textarea name="question" class="custom-input" rows="4" placeholder="Enter the academic question or problem here..." required></textarea>
                    </div>

                    <div class="option-row">
                        <div style="margin-bottom: 20px;"><label class="form-label">Option A</label><input type="text" name="option_a" class="custom-input" required></div>
                        <div style="margin-bottom: 20px;"><label class="form-label">Option B</label><input type="text" name="option_b" class="custom-input" required></div>
                        <div style="margin-bottom: 20px;"><label class="form-label">Option C</label><input type="text" name="option_c" class="custom-input" required></div>
                        <div style="margin-bottom: 20px;"><label class="form-label">Option D</label><input type="text" name="option_d" class="custom-input" required></div>
                    </div>

                    <div style="margin-bottom: 30px;">
                        <label class="form-label">Correct Solution</label>
                        <select name="correct_option" class="custom-input" style="cursor:pointer;" required>
                            <option value="">-- Designate Correct Option --</option>
                            <option value="A">Option A</option>
                            <option value="B">Option B</option>
                            <option value="C">Option C</option>
                            <option value="D">Option D</option>
                        </select>
                    </div>

                    <div class="btn-container">
                        <button type="submit" name="action" value="save_another" class="btn-action btn-save-another"><i class="fas fa-plus"></i> Save & Add Another</button>
                        <button type="submit" name="action" value="save_and_finish" class="btn-action btn-finish"><i class="fas fa-check-double"></i> Save & Review All</button>
                    </div>
                </form>
            </div>

            <div class="card" style="padding: 25px; background: #f8fafc; border: 1px dashed #e2e8f0;">
                <h4 style="margin: 0 0 15px 0; color: var(--primary); font-size: 16px;">System Guidelines</h4>
                <div style="font-size: 13px; color: #64748b; line-height: 1.8;">
                    <p>• <strong>Add Another</strong>: Saves and wipes form for high-speed data entry.</p>
                    <p>• <strong>Review All</strong>: Finalizes the current question and opens the moderation panel.</p>
                    <p>• <strong>Auto-Save</strong>: Progress is locked into the database upon each submission.</p>
                </div>
                <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;">
                <a href="exams.php" style="color: #94a3b8; text-decoration: none; font-size: 12px; font-weight: 700; display: block; text-align: center;">
                    <i class="fas fa-arrow-left me-1"></i> EXIT TO EXAM LIST
                </a>
            </div>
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