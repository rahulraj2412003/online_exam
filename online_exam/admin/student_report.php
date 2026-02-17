<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$student_id = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
if (!$student_id) {
    header("Location: students.php");
    exit;
}

/* ================= FETCH STUDENT INFO ================= */
$stmt = $conn->prepare("SELECT name, email, register_number FROM students WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) { header("Location: students.php"); exit; }

/* ================= FETCH RESULTS ================= */
$email = $student['email'];
$results_query = "SELECT e.exam_name, r.score, r.exam_date 
                  FROM results r 
                  JOIN exams e ON r.exam_id = e.exam_id 
                  WHERE r.student_email = ? 
                  ORDER BY r.exam_date DESC";
$stmt_res = $conn->prepare($results_query);
$stmt_res->bind_param("s", $email);
$stmt_res->execute();
$results = $stmt_res->get_result();

$total_attempts = $results->num_rows;

// Calculate Average Performance
$stmt_avg = $conn->prepare("SELECT AVG(score) as avg_score FROM results WHERE student_email = ?");
$stmt_avg->bind_param("s", $email);
$stmt_avg->execute();
$avg_score = $stmt_avg->get_result()->fetch_assoc()['avg_score'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transcript | <?= htmlspecialchars($student['name']) ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059;
            --bg: #f8fafc;
            --sidebar-width: 260px;
        }

        body { font-family: 'Outfit', sans-serif; background: var(--bg); margin: 0; color: #1e293b; overflow-x: hidden; }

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

        /* --- PREMIUM EXPORT BUTTON --- */
        .btn-export {
            background: var(--primary); color: white; border: none;
            padding: 12px 28px; border-radius: 14px; font-weight: 700;
            font-size: 14px; cursor: pointer; display: flex; align-items: center;
            gap: 12px; position: relative; overflow: hidden;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            box-shadow: 0 8px 20px rgba(26, 60, 109, 0.2);
        }
        .btn-export::before {
            content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.6s;
        }
        .btn-export:hover { background: #142e54; transform: translateY(-3px); box-shadow: 0 12px 25px rgba(26, 60, 109, 0.3); }
        .btn-export:hover::before { left: 100%; }
        .btn-export i { font-size: 16px; background: rgba(255, 255, 255, 0.1); padding: 6px; border-radius: 8px; }

        /* --- PROFILE CARD --- */
        .profile-card {
            background: white; border-radius: 24px; padding: 35px;
            border: 1px solid rgba(0,0,0,0.02); display: flex; align-items: center; gap: 30px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.04); margin-bottom: 30px;
        }
        .avatar-box {
            background: var(--primary); color: white; width: 80px; height: 80px;
            border-radius: 20px; display: flex; align-items: center; justify-content: center;
            font-size: 32px; box-shadow: 0 8px 16px rgba(26, 60, 109, 0.2);
        }

        /* --- STATS GRID --- */
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 40px; }
        .stat-card {
            background: white; padding: 25px; border-radius: 20px;
            border: 1px solid rgba(0,0,0,0.02); display: flex; align-items: center; gap: 20px;
        }
        .stat-icon { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .stat-blue { background: #eff6ff; color: #2563eb; }
        .stat-gold { background: #fffbeb; color: #d97706; }

        /* --- ASSESSMENT GRADEBOOK --- */
        .table-container { width: 100%; overflow-x: auto; border-radius: 20px; }
        .gradebook-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; min-width: 750px; }
        .gradebook-table th { padding: 10px 20px; font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 800; text-align: left; }
        .gradebook-table td { padding: 20px; background: white; border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9; }
        .gradebook-table td:first-child { border-left: 1px solid #f1f5f9; border-radius: 15px 0 0 15px; }
        .gradebook-table td:last-child { border-right: 1px solid #f1f5f9; border-radius: 0 15px 15px 0; }
        .score-box { background: #f1f5f9; padding: 8px 15px; border-radius: 10px; font-weight: 700; color: var(--primary); }

        /* --- PRINT STYLES --- */
        .print-only { display: none; }
        @media print {
            .sidebar, .top-navbar, .btn-export, .mobile-toggle { display: none !important; }
            .main { margin-left: 0 !important; padding: 0 !important; }
            .print-only { display: flex !important; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--primary); padding-bottom: 20px; margin-bottom: 30px; }
            .profile-card, .stat-card, .gradebook-table td { border: 1px solid #e2e8f0 !important; box-shadow: none !important; }
        }

        @media (max-width: 992px) {
            .mobile-toggle { display: flex; }
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .profile-card { flex-direction: column; text-align: center; }
            .report-header { flex-direction: column; align-items: flex-start !important; gap: 20px; }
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
            Administration / <a href="students.php" style="color: inherit; text-decoration: none;">Registry</a> / <span style="color: var(--primary); font-weight: 700;">Transcript</span>
        </div>
    </div>
    <div style="font-size: 14px; font-weight: 600; color: var(--primary);" class="nav-date">
        <i class="far fa-calendar-alt me-2"></i> <?= date('d M Y') ?>
    </div>
</header>

<div class="main">
    <div class="print-only">
        <div>
            <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 24px;">JSS ACADEMY</h1>
            <p style="margin: 5px 0 0 0; color: #64748b; font-size: 12px;">OFFICIAL PERFORMANCE RECORD</p>
        </div>
        <div style="text-align: right;">
            <p style="margin: 0; font-size: 11px; color: #94a3b8;">Record UID: <?= strtoupper(substr(md5($email), 0, 8)) ?></p>
        </div>
    </div>

    <div class="report-header" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 35px;">
        <div>
            <h2 style="font-family: 'Merriweather'; margin: 0; color: var(--primary);">Student Transcript</h2>
            <p style="color: #64748b; margin: 5px 0 0 0; font-size: 14px;">Reviewing historical data for academic auditing.</p>
        </div>
        <button onclick="window.print()" class="btn-export">
            <i class="fas fa-file-pdf"></i>
            <span>Export Official PDF</span>
        </button>
    </div>

    <div class="profile-card">
        <div class="avatar-box"><i class="fas fa-user-graduate"></i></div>
        <div style="flex: 1;">
            <h3 style="margin: 0; font-family: 'Merriweather'; color: #1e293b; font-size: 24px;"><?= htmlspecialchars($student['name']) ?></h3>
            <div style="display: flex; gap: 20px; margin-top: 10px; flex-wrap: wrap; color: #64748b; font-size: 14px;">
                <span><i class="fas fa-id-card-alt me-2" style="color: var(--accent);"></i>Reg No: <strong><?= $student['register_number'] ?></strong></span>
                <span><i class="fas fa-envelope me-2" style="color: var(--accent);"></i><?= htmlspecialchars($student['email']) ?></span>
            </div>
        </div>
        <div style="background: #f0fdf4; color: #166534; padding: 8px 16px; border-radius: 100px; font-weight: 700; font-size: 11px; border: 1px solid #bbf7d0;">
            VERIFIED RECORD
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-blue"><i class="fas fa-check-double"></i></div>
            <div>
                <h4 style="margin: 0; font-size: 24px; color: var(--primary);"><?= $total_attempts ?></h4>
                <span style="color: #94a3b8; font-size: 11px; font-weight: 700; text-transform: uppercase;">Assessments Completed</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-gold"><i class="fas fa-star"></i></div>
            <div>
                <h4 style="margin: 0; font-size: 24px; color: var(--primary);"><?= round($avg_score, 1) ?>%</h4>
                <span style="color: #94a3b8; font-size: 11px; font-weight: 700; text-transform: uppercase;">Mean Performance</span>
            </div>
        </div>
    </div>

    <h4 style="font-family: 'Merriweather'; color: #475569; margin-bottom: 20px; font-size: 18px;">Assessment Gradebook</h4>
    
    <div class="table-container">
        <table class="gradebook-table">
            <thead>
                <tr>
                    <th>Examination Subject</th>
                    <th>Date Held</th>
                    <th>Score (%)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if($total_attempts > 0): while ($row = $results->fetch_assoc()): $pass = ($row['score'] >= 40); ?>
                    <tr>
                        <td style="font-weight: 700; color: var(--primary);"><?= htmlspecialchars($row['exam_name']) ?></td>
                        <td style="color: #64748b; font-size: 14px;"><?= date('M d, Y', strtotime($row['exam_date'])) ?></td>
                        <td><span class="score-box"><?= $row['score'] ?>%</span></td>
                        <td>
                            <?php if($pass): ?>
                                <span style="color: #166534; font-weight: 700; font-size: 11px;"><i class="fas fa-circle-check me-1"></i> COMPETENT</span>
                            <?php else: ?>
                                <span style="color: #991b1b; font-weight: 700; font-size: 11px;"><i class="fas fa-circle-xmark me-1"></i> RETAKE REQ.</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr><td colspan="4" style="text-align: center; padding: 50px; color: #94a3b8;">No assessment history found for this profile.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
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