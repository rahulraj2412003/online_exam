<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['exam_id'])) {
    header("Location: exams.php");
    exit;
}

$exam_id = intval($_GET['exam_id']);

/* ================= EXAM INFO ================= */
$examQ = mysqli_query($conn, "SELECT * FROM exams WHERE exam_id = $exam_id");
if (mysqli_num_rows($examQ) !== 1) { die("Exam not found"); }
$exam = mysqli_fetch_assoc($examQ);

/* ================= ANALYTICS QUERIES ================= */
$qCountQuery = mysqli_query($conn, "SELECT COUNT(*) AS c FROM exam_questions WHERE exam_id = $exam_id");
$qCount = ($qCountQuery) ? mysqli_fetch_assoc($qCountQuery)['c'] : 0;

$attemptedQuery = mysqli_query($conn, "SELECT COUNT(DISTINCT student_email) AS c FROM results WHERE exam_id = $exam_id");
$attempted = ($attemptedQuery) ? mysqli_fetch_assoc($attemptedQuery)['c'] : 0;

$passQuery = mysqli_query($conn, "SELECT COUNT(*) AS c FROM results WHERE exam_id = $exam_id AND score >= 40");
$pass = ($passQuery) ? mysqli_fetch_assoc($passQuery)['c'] : 0;

$failQuery = mysqli_query($conn, "SELECT COUNT(*) AS c FROM results WHERE exam_id = $exam_id AND score < 40");
$fail = ($failQuery) ? mysqli_fetch_assoc($failQuery)['c'] : 0;

/* ================= STUDENT LIST ================= */
$results = mysqli_query($conn, "SELECT student_email, total_questions, correct_answers, score, exam_date FROM results WHERE exam_id = $exam_id ORDER BY score DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Analytics | JSS Academic</title>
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

        /* --- NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: var(--glass); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.08);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; z-index: 1000; transition: 0.3s ease;
        }

        .main { padding: 110px 40px 40px 40px; margin-left: var(--sidebar-width); transition: 0.3s ease; }

        .sidebar-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.4); z-index: 1040; display: none; opacity: 0; transition: 0.3s;
        }

        /* --- KPI BOXES --- */
        .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .kpi-box { 
            background: white; padding: 25px; border-radius: 20px; 
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            transition: 0.3s; border: 1px solid transparent;
        }
        .kpi-box:hover { border-color: var(--accent); transform: translateY(-5px); }
        .kpi-box i { color: var(--accent); font-size: 20px; margin-bottom: 10px; display: block; }
        .kpi-box h3 { margin: 0; font-size: 28px; color: var(--primary); font-weight: 700; }
        .kpi-box span { font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700; letter-spacing: 1px; }

        /* --- CONTENT CARDS --- */
        .report-grid { display: grid; grid-template-columns: 1fr 380px; gap: 30px; }
        .card { background: white; border-radius: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; border: 1px solid rgba(0,0,0,0.05); }
        .card-header { padding: 25px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .card-title { font-weight: 700; color: var(--primary); margin: 0; display: flex; align-items: center; gap: 10px; font-size: 18px; }

        .search-box { position: relative; }
        .search-box input { 
            padding: 10px 15px 10px 35px; border-radius: 12px; border: 1px solid #e2e8f0; 
            font-size: 13px; outline: none; width: 220px; font-family: 'Outfit';
        }
        .search-box i { position: absolute; left: 12px; top: 13px; color: #94a3b8; }

        /* --- TABLE STYLE --- */
        .table-area { padding: 10px; max-height: 600px; overflow-y: auto; }
        .std-table { width: 100%; border-collapse: collapse; }
        .std-table th { position: sticky; top: 0; background: white; text-align: left; padding: 15px; font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        .std-table td { padding: 15px; border-bottom: 1px solid #f8fafc; vertical-align: middle; }
        
        .rank-circle { width: 32px; height: 32px; background: #f1f5f9; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--primary); }
        .score-pill { padding: 6px 14px; border-radius: 10px; font-weight: 700; font-size: 13px; color: white; display: inline-block; }

        .btn-pdf { 
            background: var(--primary); color: white; border: none; padding: 12px 24px; 
            border-radius: 14px; font-weight: 600; cursor: pointer; display: flex; 
            align-items: center; gap: 8px; font-size: 14px; transition: 0.3s;
        }
        .btn-pdf:hover { opacity: 0.9; transform: scale(1.02); }

        @media (max-width: 1100px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .report-grid { grid-template-columns: 1fr; }
            .kpi-row { grid-template-columns: repeat(2, 1fr); }
            .sidebar-overlay.active { display: block; opacity: 1; }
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
            Management / <span style="color: var(--primary); font-weight: 700;">Performance Analytics</span>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 42px; height: 42px; background: var(--primary); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white;">
            <i class="fas fa-chart-line"></i>
        </div>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 35px;">
            <div>
                <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 32px;"><?= htmlspecialchars($exam['exam_name']) ?></h1>
                <p style="margin: 8px 0 0 0; color: #64748b; font-size: 15px;">Detailed analytics and candidate scoring breakdown.</p>
            </div>
            <button class="btn-pdf" onclick="window.print()">
                <i class="fas fa-file-pdf"></i> Export Report
            </button>
        </div>

        <div class="kpi-row">
            <div class="kpi-box">
                <i class="fas fa-list-check"></i>
                <span>Total Questions</span>
                <h3><?= $qCount ?></h3>
            </div>
            <div class="kpi-box">
                <i class="fas fa-users-viewfinder"></i>
                <span>Submissions</span>
                <h3><?= $attempted ?></h3>
            </div>
            <div class="kpi-box">
                <i class="fas fa-hourglass-half"></i>
                <span>Duration</span>
                <h3><?= $exam['duration'] ?>m</h3>
            </div>
            <div class="kpi-box">
                <i class="fas fa-graduation-cap"></i>
                <span>Pass Rate</span>
                <h3><?= ($attempted > 0) ? round(($pass/$attempted)*100) : 0 ?>%</h3>
            </div>
        </div>

        <div class="report-grid">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-trophy" style="color: var(--accent);"></i> Student Rankings</h4>
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="studentSearch" placeholder="Filter by email...">
                    </div>
                </div>
                <div class="table-area">
                    <table class="std-table" id="studentTable">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Student Email</th>
                                <th>Accuracy</th>
                                <th>Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = 1;
                            mysqli_data_seek($results, 0); 
                            while ($row = mysqli_fetch_assoc($results)): 
                                $isPass = $row['score'] >= 40;
                                $accuracy = ($row['total_questions'] > 0) ? ($row['correct_answers'] / $row['total_questions']) * 100 : 0;
                            ?>
                            <tr>
                                <td><div class="rank-circle"><?= $rank++ ?></div></td>
                                <td>
                                    <div style="font-weight: 700; color: var(--primary); font-size: 14px;"><?= $row['student_email'] ?></div>
                                    <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Taken: <?= date('M d, h:i A', strtotime($row['exam_date'])) ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 12px; font-weight: 600; margin-bottom: 5px;"><?= round($accuracy, 1) ?>%</div>
                                    <div style="width: 120px; height: 6px; background: #f1f5f9; border-radius: 10px; overflow: hidden;">
                                        <div style="width: <?= $accuracy ?>%; height: 100%; background: var(--accent);"></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="score-pill" style="background: <?= $isPass ? 'var(--primary)' : '#ef4444' ?>;">
                                        <?= $row['score'] ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-chart-pie" style="color: var(--accent);"></i> Distribution</h4>
                </div>
                <div style="padding: 40px 30px; text-align: center;">
                    <div style="height: 250px; margin-bottom: 30px;">
                        <canvas id="resultChart"></canvas>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; background: #f8fafc; padding: 20px; border-radius: 18px; border: 1px solid #edf2f7;">
                        <div style="text-align: center; flex: 1;">
                            <span style="font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 800;">Passed</span>
                            <div style="font-size: 22px; font-weight: 800; color: var(--primary);"><?= $pass ?></div>
                        </div>
                        <div style="width: 1px; background: #e2e8f0;"></div>
                        <div style="text-align: center; flex: 1;">
                            <span style="font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 800;">Failed</span>
                            <div style="font-size: 22px; font-weight: 800; color: #ef4444;"><?= $fail ?></div>
                        </div>
                    </div>

                    <div style="margin-top: 35px; text-align: left; padding: 15px; background: #fffbeb; border-radius: 12px; border: 1px solid #fef3c7;">
                        <p style="font-size: 12px; color: #92400e; margin: 0; line-height: 1.5;">
                            <i class="fas fa-circle-info me-2"></i> 
                            Grading is based on a <strong>40% passing threshold</strong>. Performance data is updated in real-time.
                        </p>
                    </div>
                </div>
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

    // --- SEARCH LOGIC ---
    document.getElementById('studentSearch').addEventListener('keyup', function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll('#studentTable tbody tr');
        rows.forEach(row => {
            let email = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            row.style.display = email.includes(filter) ? '' : 'none';
        });
    });

    // --- CHART CONFIG ---
    const ctx = document.getElementById('resultChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Pass', 'Fail'],
            datasets: [{
                data: [<?= $pass ?>, <?= $fail ?>],
                backgroundColor: ['#1a3c6d', '#ef4444'],
                hoverOffset: 15,
                borderWidth: 8,
                borderColor: '#ffffff'
            }]
        },
        options: {
            maintainAspectRatio: false,
            cutout: '75%',
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>

</body>
</html>