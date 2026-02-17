<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['student'])) {
    header("Location: ../student_login.php");
    exit;
}

if (!isset($_GET['exam_id'])) { die("Access Denied: Missing Parameter"); }

$exam_id = (int)$_GET['exam_id'];
$student_email = $_SESSION['student_email'];

/* ================= SECURE EXAM FETCH ================= */
$stmt = $conn->prepare("SELECT * FROM exams WHERE exam_id = ? AND status = 'active' LIMIT 1");
$stmt->bind_param("i", $exam_id);
$stmt->execute();
$exam = $stmt->get_result()->fetch_assoc();

if (!$exam) { die("Examination currently unavailable."); }

/* ================= WINDOW VALIDATION ================= */
$current_time = date('Y-m-d H:i:s');
$start_window = $exam['start_date'] . ' ' . $exam['start_time'];
$end_window   = $exam['end_date'] . ' 23:59:59';

if ($current_time < $start_window || $current_time > $end_window) {
    die("The examination window is not active.");
}

// Check for previous attempt
$checkStmt = $conn->prepare("SELECT 1 FROM results WHERE student_email = ? AND exam_id = ? LIMIT 1");
$checkStmt->bind_param("si", $student_email, $exam_id);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows > 0) { 
    die("Submission already exists for this candidate."); 
}

/* ================= FETCH QUESTIONS ================= */
$qStmt = $conn->prepare("SELECT * FROM exam_questions WHERE exam_id = ? ORDER BY exam_question_id ASC");
$qStmt->bind_param("i", $exam_id);
$qStmt->execute();
$questions = $qStmt->get_result();
$durationSeconds = ((int)$exam['duration']) * 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Assessment | JSS Academy</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0f172a;
            --accent: #c5a059;
            --surface: #1e293b;
            --text-light: #f1f5f9;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--primary);
            color: var(--text-light);
            user-select: none; /* Anti-copy measure */
            min-height: 100vh;
        }

        /* --- ASSESSMENT HUB (HEADER) --- */
        .assessment-hub {
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .timer-box {
            background: rgba(197, 160, 89, 0.1);
            border: 1px solid var(--accent);
            color: var(--accent);
            padding: 8px 25px;
            border-radius: 12px;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* --- PROGRESS TRACKER --- */
        .progress-bar-container {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: rgba(255,255,255,0.05);
            z-index: 1001;
        }
        #topProgress {
            height: 100%;
            background: var(--accent);
            width: 0%;
            transition: 0.3s;
            box-shadow: 0 0 15px var(--accent);
        }

        /* --- QUESTION UI --- */
        .question-wrapper {
            background: var(--surface);
            border-radius: 24px;
            padding: 40px;
            margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,0.05);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .q-tag {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--accent);
            margin-bottom: 15px;
            display: block;
        }

        .q-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.35rem;
            line-height: 1.5;
            margin-bottom: 30px;
        }

        /* --- OPTIONS --- */
        .options-list { display: flex; flex-direction: column; gap: 12px; }

        .option-tile {
            display: flex;
            align-items: center;
            padding: 18px 25px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            cursor: pointer;
            transition: 0.25s;
        }

        .option-tile:hover {
            background: rgba(255,255,255,0.07);
            border-color: var(--accent);
        }

        .option-tile.selected {
            background: rgba(197, 160, 89, 0.1);
            border-color: var(--accent);
            box-shadow: inset 0 0 10px rgba(197, 160, 89, 0.05);
        }

        .option-tile input[type="radio"] {
            appearance: none;
            width: 18px; height: 18px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            margin-right: 15px;
            transition: 0.2s;
        }

        .option-tile input[type="radio"]:checked {
            border-color: var(--accent);
            background: var(--accent);
            box-shadow: 0 0 0 4px rgba(197, 160, 89, 0.2);
        }

        .btn-finalize {
            background: var(--accent);
            color: var(--primary);
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            padding: 20px 50px;
            border-radius: 15px;
            border: none;
            transition: 0.3s;
        }

        .btn-finalize:hover {
            background: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(197, 160, 89, 0.3);
        }

        @media (max-width: 768px) {
            .question-wrapper { padding: 25px; }
            .q-text { font-size: 1.15rem; }
        }
    </style>
</head>
<body oncontextmenu="return false;">

<div class="progress-bar-container">
    <div id="topProgress"></div>
</div>

<nav class="assessment-hub">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <span class="q-tag mb-0">Live Terminal</span>
            <h5 class="mb-0 fw-bold"><?= htmlspecialchars($exam['exam_name']) ?></h5>
        </div>
        <div class="timer-box" id="timerDisplay">
            <i class="far fa-clock"></i>
            <span>00:00</span>
        </div>
    </div>
</nav>

<div class="container mt-5 pb-5">
    <form id="examForm" method="POST" action="submit_exam.php">
        <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
        
        <?php $idx = 1; while ($q = $questions->fetch_assoc()) { ?>
            <div class="question-wrapper" id="q-<?= $q['exam_question_id'] ?>">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="q-tag">Assessment Item #<?= sprintf("%02d", $idx) ?></span>
                    <span class="text-muted small">Score Value: 1.0</span>
                </div>
                
                <div class="q-text"><?= htmlspecialchars($q['question']) ?></div>
                
                <div class="options-list">
                    <?php foreach(['a', 'b', 'c', 'd'] as $letter) { 
                        $val = strtoupper($letter);
                        $optText = $q['option_'.$letter];
                    ?>
                        <label class="option-tile">
                            <input type="radio" 
                                   name="answers[<?= $q['exam_question_id'] ?>]" 
                                   value="<?= $val ?>" 
                                   onclick="highlightSelected(this)">
                            <span><?= htmlspecialchars($optText) ?></span>
                        </label>
                    <?php } ?>
                </div>
            </div>
        <?php $idx++; } ?>

        <div class="text-center mt-5">
            <button type="button" class="btn-finalize" onclick="confirmSubmission()">
                Submit Assessment
            </button>
        </div>
    </form>
</div>

<script>
    let timeLeft = <?= $durationSeconds ?>;
    const totalTime = <?= $durationSeconds ?>;

    function startTimer() {
        const display = document.querySelector('#timerDisplay span');
        const bar = document.querySelector('#topProgress');
        
        const timerInterval = setInterval(() => {
            const mins = Math.floor(timeLeft / 60);
            const secs = timeLeft % 60;
            
            display.textContent = `${String(mins).padStart(2,'0')}:${String(secs).padStart(2,'0')}`;
            
            // Progress Bar (Time elapsed)
            const progress = ((totalTime - timeLeft) / totalTime) * 100;
            bar.style.width = progress + "%";

            // Warning: Less than 5 mins
            if (timeLeft < 300) {
                document.querySelector('.timer-box').style.borderColor = "#f87171";
                document.querySelector('.timer-box').style.color = "#f87171";
            }

            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                forceSubmit();
            }
            timeLeft--;
        }, 1000);
    }

    function highlightSelected(radio) {
        const container = radio.closest('.options-list');
        container.querySelectorAll('.option-tile').forEach(tile => tile.classList.remove('selected'));
        radio.closest('.option-tile').classList.add('selected');
    }

    function confirmSubmission() {
        if(confirm("CONFIRMATION: You are about to finalize your submission. Irreversible action. Continue?")) {
            document.getElementById('examForm').submit();
        }
    }

    function forceSubmit() {
        alert("SESSION EXPIRED: Your assessment is being synchronized automatically.");
        document.getElementById('examForm').submit();
    }

    // Basic Security: Block Ctrl+C, Ctrl+U, F12
    document.onkeydown = function(e) {
        if (e.ctrlKey && (e.keyCode === 67 || e.keyCode === 85 || e.keyCode === 73 || e.keyCode === 83)) return false;
        if (e.keyCode === 123) return false;
    };

    window.onload = startTimer;
</script>

</body>
</html>