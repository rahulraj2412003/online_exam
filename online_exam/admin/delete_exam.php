<?php
session_start();
include '../includes/db.php';

/**
 * EXAM DELETE CONTROLLER
 * Part of the JSS Academic 2026 Project
 * Logic: Deletes exam and questions only if 0 attempts exist.
 */

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$exam_id = (int)($_GET['exam_id'] ?? 0);

if ($exam_id <= 0) {
    header("Location: exams.php");
    exit;
}

/* ================= INTEGRITY CHECK ================= */
// Check if any students have already attempted this exam
// We use Prepared Statements for security across the 2026 suite
$check_stmt = $conn->prepare("SELECT COUNT(*) as c FROM results WHERE exam_id = ?");
$check_stmt->bind_param("i", $exam_id);
$check_stmt->execute();
$attempts = $check_stmt->get_result()->fetch_assoc()['c'];

if ($attempts > 0) {
    // If attempts exist, deletion is forbidden to preserve academic records.
    // We pass a structured message for the new dashboard UI to display.
    $_SESSION['toast_msg'] = "Integrity Lock: Cannot delete exam with $attempts active records.";
    $_SESSION['toast_type'] = "error";
    header("Location: exams.php");
    exit;
}

/* ================= DELETE OPERATION ================= */
// Using a Transaction to ensure database atomicity
$conn->begin_transaction();

try {
    // 1. Remove associated questions first
    $stmt1 = $conn->prepare("DELETE FROM exam_questions WHERE exam_id = ?");
    $stmt1->bind_param("i", $exam_id);
    $stmt1->execute();

    // 2. Remove the exam entry
    $stmt2 = $conn->prepare("DELETE FROM exams WHERE exam_id = ?");
    $stmt2->bind_param("i", $exam_id);
    $stmt2->execute();

    $conn->commit();
    
    // Success feedback for the unified theme
    $_SESSION['toast_msg'] = "Exam and associated questions deleted successfully.";
    $_SESSION['toast_type'] = "success";

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['toast_msg'] = "Database Error: Deletion failed.";
    $_SESSION['toast_type'] = "error";
}

/* ================= REDIRECT ================= */
header("Location: exams.php");
exit;