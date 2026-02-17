<?php
$current_page = basename($_SERVER['PHP_SELF']);
$adminEmail = $_SESSION['admin_email'] ?? 'admin@exam.com';

// Grouping related pages
$exam_pages = ['exams.php', 'manage_questions.php', 'review_exam.php', 'create_exam_questions.php'];
$student_pages = ['students.php', 'student_report.php'];
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- SIDEBAR BASE STYLES --- */
    .sidebar {
        background: #1a3c6d;
        color: #fff;
        height: 100vh;
        width: 260px;
        position: fixed;
        left: 0;
        top: 0;
        padding: 30px 20px;
        display: flex;
        flex-direction: column;
        z-index: 2000;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-sizing: border-box; /* Ensures padding doesn't affect width */
    }

    .sidebar h2 {
        font-family: 'Merriweather', serif;
        font-size: 20px;
        letter-spacing: 1px;
        margin-bottom: 35px;
        text-align: center;
        color: #c5a059; /* Accent Gold */
        border-bottom: 1px solid rgba(255,255,255,0.1);
        padding-bottom: 20px;
    }

    .admin-box {
        background: rgba(255, 255, 255, 0.05);
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 30px;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .admin-box span {
        font-size: 10px;
        text-transform: uppercase;
        color: #94a3b8;
        font-weight: 700;
        display: block;
        margin-bottom: 4px;
    }

    .admin-box h4 {
        margin: 0;
        font-size: 13px;
        font-weight: 500;
        color: #f8fafc;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .menu {
        list-style: none;
        padding: 0;
        margin: 0;
        flex-grow: 1;
    }

    .menu li { margin-bottom: 8px; }

    .menu li a {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #cbd5e0;
        text-decoration: none;
        padding: 12px 16px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .menu li a i { width: 20px; text-align: center; }

    .menu li a:hover {
        background: rgba(255, 255, 255, 0.08);
        color: #fff;
    }

    .menu li.active a {
        background: #c5a059 !important;
        color: #1a3c6d !important;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(197, 160, 89, 0.3);
    }

    .menu li.logout {
        margin-top: auto;
        border-top: 1px solid rgba(255,255,255,0.1);
        padding-top: 20px;
    }

    .menu li.logout a { color: #fca5a5; }

    /* --- MOBILE RESPONSIVE FIX --- */
    @media (max-width: 992px) {
        .sidebar {
            /* Force movement to -300px to ensure complete hiding */
            left: -300px !important; 
            box-shadow: none !important;
        }

        .sidebar.active {
            /* Slide back to 0 when toggled */
            left: 0 !important;
            box-shadow: 15px 0 30px rgba(0,0,0,0.5) !important;
        }
    }
</style>

<div class="sidebar">
    <h2>JSS ACADEMIC</h2>

    <div class="admin-box">
        <span>Identity Verified</span>
        <h4><?= htmlspecialchars($adminEmail) ?></h4>
    </div>

    <ul class="menu">
        <li class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
        </li>
        <li class="<?= in_array($current_page, $student_pages) ? 'active' : '' ?>">
            <a href="students.php"><i class="fas fa-user-graduate"></i> Student Registry</a>
        </li>
        <li class="<?= in_array($current_page, $exam_pages) ? 'active' : '' ?>">
            <a href="exams.php"><i class="fas fa-file-invoice"></i> Examination Hub</a>
        </li>
        <li class="<?= $current_page == 'schedule_exam.php' ? 'active' : '' ?>">
            <a href="schedule_exam.php"><i class="fas fa-calendar-check"></i> Session Planner</a>
        </li>
        <li class="<?= $current_page == 'exam_results.php' ? 'active' : '' ?>">
            <a href="exam_results.php"><i class="fas fa-chart-bar"></i> Performance Reports</a>
        </li>
        
        <li class="logout">
            <a href="../logout.php"><i class="fas fa-power-off"></i> Logout Session</a>
        </li>
    </ul>
</div>