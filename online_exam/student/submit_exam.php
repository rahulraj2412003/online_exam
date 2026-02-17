<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['student'])) {
    header("Location: ../student_login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['exam_id'])) {
    header("Location: student_dashboard.php");
    exit;
}

$student_email = $_SESSION['student_email'];
$exam_id = (int)$_POST['exam_id'];
$user_answers = $_POST['answers'] ?? [];

/* ================= 1. PREVENT DUPLICATES ================= */
$stmt = $conn->prepare("SELECT result_id FROM results WHERE student_email = ? AND exam_id = ?");
$stmt->bind_param("si", $student_email, $exam_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    header("Location: exam_result.php?exam_id=$exam_id");
    exit;
}

/* ================= 2. EVALUATION & SAVING ANSWERS ================= */
$qStmt = $conn->prepare("SELECT exam_question_id, correct_option FROM exam_questions WHERE exam_id = ?");
$qStmt->bind_param("i", $exam_id);
$qStmt->execute();
$qResult = $qStmt->get_result();

$total_questions = $qResult->num_rows;
$correct_count = 0;

// Prepare the statement to save individual answers for the breakdown
$saveAns = $conn->prepare("INSERT INTO student_answers (student_email, exam_id, question_id, selected_option) VALUES (?, ?, ?, ?)");

while ($q = $qResult->fetch_assoc()) {
    $qid = $q['exam_question_id'];
    $correct_key = strtoupper(trim($q['correct_option']));
    $submitted_answer = isset($user_answers[$qid]) ? strtoupper(trim($user_answers[$qid])) : 'N/A';

    // Check if correct
    if ($submitted_answer === $correct_key) {
        $correct_count++;
    }

    // SAVE TO DATABASE for the "Correct/Wrong" display later
    $saveAns->bind_param("siis", $student_email, $exam_id, $qid, $submitted_answer);
    $saveAns->execute();
}

/* ================= 3. SCORING ================= */
$score = ($total_questions > 0) ? round(($correct_count / $total_questions) * 100) : 0;

/* ================= 4. SAVE FINAL RESULT ================= */
$insertStmt = $conn->prepare("
    INSERT INTO results (student_email, exam_id, total_questions, correct_answers, score, exam_date) 
    VALUES (?, ?, ?, ?, ?, NOW())
");
$insertStmt->bind_param("siiii", $student_email, $exam_id, $total_questions, $correct_count, $score);

if ($insertStmt->execute()) {
    header("refresh:1;url=exam_result.php?exam_id=$exam_id&status=finalized");
} else {
    die("Database Error: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Synchronizing... | JSS Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;600&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #111827; --accent: #c5a059; }
        body { background: var(--primary); color: white; font-family: 'Outfit', sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .processing-hub { text-align: center; }
        .loader-ring { position: relative; width: 80px; height: 80px; margin: 0 auto 30px; }
        .loader-ring div { box-sizing: border-box; display: block; position: absolute; width: 64px; height: 64px; margin: 8px; border: 3px solid var(--accent); border-radius: 50%; animation: ring 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite; border-color: var(--accent) transparent transparent transparent; }
        @keyframes ring { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .status-text { letter-spacing: 4px; font-size: 0.75rem; text-transform: uppercase; font-weight: 600; color: var(--accent); }
    </style>
</head>
<body>
    <div class="processing-hub">
        <div class="loader-ring"><div></div><div></div><div></div><div></div></div>
        <div class="status-text">Synchronizing Registry</div>
    </div>
</body>
</html>