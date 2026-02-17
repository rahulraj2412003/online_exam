<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// KPI Queries
$students = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM students"))['c'] ?? 0;
$exams    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM exams"))['c'] ?? 0;
$attempts = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM results"))['c'] ?? 0;
$active   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM exams WHERE status='active'"))['c'] ?? 0;

// Participation Data
$res = mysqli_query($conn,"SELECT COUNT(DISTINCT student_email) c FROM results");
$attemptedStudents = mysqli_fetch_assoc($res)['c'] ?? 0;
$pendingStudents = max(0, $students - $attemptedStudents);

// Chart Data
$chartLabels = []; $chartData = [];
$activity = mysqli_query($conn, "SELECT DATE(exam_date) d, COUNT(*) c FROM results GROUP BY DATE(exam_date) ORDER BY d ASC LIMIT 7");
while ($row = mysqli_fetch_assoc($activity)) {
    $chartLabels[] = date("M d", strtotime($row['d']));
    $chartData[] = $row['c'];
}
$examList = mysqli_query($conn, "SELECT exam_id, exam_name, status FROM exams ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Institutional Dashboard | JSS Academic</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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

        /* --- KPI SECTION --- */
        .kpi-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }

        .kpi-card { 
            background: white; 
            padding: 25px; 
            border-radius: 20px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); 
            text-align: left;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.03);
        }
        .kpi-card::after {
            content: ''; position: absolute; top: 0; right: 0; width: 5px; height: 100%;
            background: var(--accent); opacity: 0.6;
        }
        .kpi-card h4 { margin: 10px 0 0 0; font-size: 28px; color: var(--primary); font-weight: 700; }
        .kpi-card span { font-size: 11px; color: #94a3b8; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }

        /* --- CONTENT CARDS --- */
        .dashboard-grid { 
            display: grid; 
            grid-template-columns: 1.6fr 1fr; 
            gap: 25px; 
        }

        .card { 
            background: white; 
            padding: 30px; 
            border-radius: 24px; 
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.02);
        }

        .card-title { 
            font-weight: 700; font-size: 18px; margin-bottom: 25px; 
            color: var(--primary); display: flex; align-items: center; gap: 12px; 
        }

        /* --- TABLE --- */
        .table-scroll { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; color: #94a3b8; padding: 15px; text-transform: uppercase; letter-spacing: 1px; }
        td { padding: 18px 15px; border-top: 1px solid #f1f5f9; font-size: 14px; }
        
        .status-pill {
            padding: 6px 14px; border-radius: 10px; font-size: 11px; font-weight: 800; text-transform: uppercase;
        }

        /* --- RESPONSIVE --- */
        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .dashboard-grid { grid-template-columns: 1fr; }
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
            Portal / <span style="color: var(--primary); font-weight: 700;">Dashboard</span>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 12px; font-size: 14px; color: #64748b;">
        <i class="far fa-calendar-alt"></i>
        <strong><?= date('M d, Y') ?></strong>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div style="margin-bottom: 35px;">
            <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 32px;">Institutional Overview</h1>
            <p style="color: #64748b; margin: 5px 0 0 0;">Welcome back, Administrator. Here is the current academic status.</p>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <span>Total Enrollment</span>
                <h4><?= number_format($students) ?></h4>
            </div>
            <div class="kpi-card">
                <span>Academic Modules</span>
                <h4><?= number_format($exams) ?></h4>
            </div>
            <div class="kpi-card">
                <span>Active Sessions</span>
                <h4><?= number_format($active) ?></h4>
            </div>
            <div class="kpi-card">
                <span>Submissions</span>
                <h4><?= number_format($attempts) ?></h4>
            </div>
        </div>

        <div class="card" style="margin-bottom: 30px;">
            <div class="card-title"><i class="fas fa-layer-group" style="color: var(--accent);"></i> Recent Examination Modules</div>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Module Title</th>
                            <th>Current Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($exam = mysqli_fetch_assoc($examList)): ?>
                        <tr>
                            <td><strong style="color: var(--primary);"><?= htmlspecialchars($exam['exam_name']) ?></strong></td>
                            <td>
                                <span class="status-pill" style="background: <?= $exam['status'] == 'active' ? '#ecfdf5' : '#fef2f2' ?>; color: <?= $exam['status'] == 'active' ? '#059669' : '#dc2626' ?>;">
                                    <?= $exam['status'] ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="exam_view.php?exam_id=<?= $exam['exam_id'] ?>" style="color: var(--accent); text-decoration: none; font-weight: 700; font-size: 13px;">
                                    View Report <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <div class="card-title"><i class="fas fa-chart-line" style="color: var(--accent);"></i> Submission Velocity</div>
                <div style="height: 300px;"><canvas id="activityChart"></canvas></div>
            </div>
            <div class="card">
                <div class="card-title"><i class="fas fa-chart-pie" style="color: var(--accent);"></i> Engagement Distribution</div>
                <div style="height: 300px;"><canvas id="participationChart"></canvas></div>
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

    // --- CHART.JS CONFIGURATION ---
    const ctxActivity = document.getElementById('activityChart').getContext('2d');
    new Chart(ctxActivity, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Submissions',
                data: <?= json_encode($chartData) ?>,
                borderColor: '#1a3c6d',
                backgroundColor: 'rgba(26, 60, 109, 0.05)',
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: 5,
                pointBackgroundColor: '#c5a059',
                pointBorderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });

    const ctxParticipation = document.getElementById('participationChart').getContext('2d');
    new Chart(ctxParticipation, {
        type: 'doughnut',
        data: {
            labels: ['Attempted', 'Pending'],
            datasets: [{
                data: [<?= $attemptedStudents ?>, <?= $pendingStudents ?>],
                backgroundColor: ['#1a3c6d', '#f1f5f9'],
                hoverOffset: 4,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20, font: { family: 'Outfit', size: 12 } } }
            }
        }
    });
</script>

</body>
</html>