<?php
// includes/auth_student.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| STUDENT AUTH GUARD
|--------------------------------------------------------------------------
| This file protects all student pages.
| Include this at the TOP of every student PHP file.
*/

if (
    !isset($_SESSION['student']) ||
    $_SESSION['student'] !== true ||
    !isset($_SESSION['student_id'])
) {
    header("Location: ../student_login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| SAFE GLOBAL VARIABLES
|--------------------------------------------------------------------------
| These will be available in all student pages
*/

$student_id    = $_SESSION['student_id'];
$student_name  = $_SESSION['student_name'] ?? '';
$student_email = $_SESSION['student_email'] ?? '';
