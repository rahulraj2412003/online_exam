<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['student']) || !isset($_GET['exam_id'])) {
    header("Location: ../student_login.php");
    exit;
}

$student_email = $_SESSION['student_email'];
$exam_id = (int)$_GET['exam_id'];

/* ================= 1. FETCH SUMMARY ================= */
$stmt = $conn->prepare("SELECT r.*, e.exam_name FROM results r JOIN exams e ON r.exam_id = e.exam_id WHERE r.student_email = ? AND r.exam_id = ?");
$stmt->bind_param("si", $student_email, $exam_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) { die("Assessment record not found."); }

/* ================= 2. SMART COLUMN DETECTION ================= */
// Check if the column is 'question', 'question_text', or 'question_title'
$col_check = $conn->query("SHOW COLUMNS FROM exam_questions LIKE 'question_text'");
$q_col = ($col_check->num_rows > 0) ? "question_text" : "question";

/* ================= 3. FETCH BREAKDOWN ================= */
$query = "
    SELECT 
        q.$q_col AS question_val, 
        q.correct_option, 
        sa.selected_option 
    FROM exam_questions q
    INNER JOIN student_answers sa ON q.exam_question_id = sa.question_id 
    WHERE sa.student_email = ? AND sa.exam_id = ?
";
$qStmt = $conn->prepare($query);
$qStmt->bind_param("si", $student_email, $exam_id);
$qStmt->execute();
$answers = $qStmt->get_result();
$has_details = ($answers->num_rows > 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transcript | <?= htmlspecialchars($data['exam_name']) ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #111827;
            --accent: #c5a059;
            --pass: #10b981;
            --fail: #ef4444;
            --bg: #f8fafc;
        }

        body { background-color: var(--bg); font-family: 'Outfit', sans-serif; padding: 40px 15px; }

        .report-card {
            background: white;
            max-width: 850px;
            margin: 0 auto;
            border-radius: 35px;
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0,0,0,0.08);
            border: 1px solid #e2e8f0;
        }

        .header-box {
            background: var(--primary);
            padding: 60px 40px;
            text-align: center;
            color: white;
            position: relative;
        }

        .score-circle {
            background: white;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: -60px auto 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            z-index: 5;
            border: 5px solid white;
        }

        .score-circle h1 { margin: 0; color: var(--primary); font-weight: 800; font-size: 2.2rem; }
        .score-circle span { font-size: 0.6rem; font-weight: 700; color: var(--accent); text-transform: uppercase; }

        .analysis-container { padding: 40px 60px; }

        .answer-card {
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 15px;
            border: 1px solid #f1f5f9;
            display: flex;
            gap: 20px;
            transition: 0.3s;
        }

        .answer-card.correct { border-left: 6px solid var(--pass); background: #f0fdf4; }
        .answer-card.wrong { border-left: 6px solid var(--fail); background: #fef2f2; }

        .icon-box {
            width: 40px; height: 40px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .correct .icon-box { background: var(--pass); color: white; }
        .wrong .icon-box { background: var(--fail); color: white; }

        .btn-gold {
            background: var(--primary);
            color: var(--accent);
            padding: 15px 30px;
            border-radius: 15px;
            font-weight: 700;
            border: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
            transition: 0.3s;
        }
        .btn-gold:hover { background: var(--accent); color: white; transform: translateY(-2px); }

        @media print { .no-print { display: none; } body { padding: 0; } .report-card { box-shadow: none; border: 1px solid #eee; } }
    </style>
</head>
<body>

<div class="report-card">
    <div class="header-box">
        <h6 class="text-uppercase mb-2" style="color: var(--accent); letter-spacing: 5px;">Official Transcript</h6>
        <h2 style="font-family: 'Playfair Display', serif;"><?= htmlspecialchars($data['exam_name']) ?></h2>
        <p class="text-white-50 small mt-2"><?= $student_email ?></p>
    </div>

    <div class="score-circle">
        <h1><?= round($data['score']) ?></h1>
        <span>Score %</span>
    </div>

    <div class="analysis-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">Performance Analysis</h5>
            <span class="badge bg-dark rounded-pill py-2 px-3"><?= $data['correct_answers'] ?> / <?= $data['total_questions'] ?> Correct</span>
        </div>

        <?php if ($has_details): ?>
            <?php $i = 1; while($row = $answers->fetch_assoc()): 
                $is_correct = (strtoupper(trim($row['selected_option'])) === strtoupper(trim($row['correct_option']))); 
            ?>
            <div class="answer-card <?= $is_correct ? 'correct' : 'wrong' ?>">
                <div class="icon-box">
                    <i class="fas <?= $is_correct ? 'fa-check' : 'fa-times' ?>"></i>
                </div>
                <div>
                    <p class="mb-2 fw-bold text-dark">Q<?= $i++ ?>. <?= htmlspecialchars($row['question_val']) ?></p>
                    <div class="small">
                        <span class="text-muted">Selection:</span> 
                        <span class="fw-bold <?= $is_correct ? 'text-success' : 'text-danger' ?>"><?= htmlspecialchars($row['selected_option']) ?></span>
                        
                        <?php if(!$is_correct): ?>
                            <span class="mx-2 text-muted">|</span>
                            <span class="text-muted">Key:</span> 
                            <span class="text-success fw-bold"><?= htmlspecialchars($row['correct_option']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5 border rounded-4 bg-light">
                <i class="fas fa-folder-open fa-3x mb-3 text-muted opacity-25"></i>
                <p class="text-muted">No question data found for this session.</p>
                <small>Ensure the <b>student_answers</b> table is created and populated.</small>
            </div>
        <?php endif; ?>

        <div class="mt-5 d-flex gap-3 no-print">
            <button onclick="window.print()" class="btn-gold flex-grow-1">
                <i class="fas fa-print me-2"></i> Print Report
            </button>
            <a href="dashboard.php" class="btn btn-outline-dark px-4 py-3 rounded-4 fw-bold">
                Exit
            </a>
        </div>
    </div>
</div>

<div class="text-center mt-4 no-print text-muted small">
    JSS Academy © 2026 • Secure Digital Result
</div>

</body>
</html>