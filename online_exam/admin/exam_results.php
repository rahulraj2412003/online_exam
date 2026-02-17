<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// Optimized Query for Analytics
$query = "SELECT e.exam_name, COUNT(r.result_id) AS attempts,
                 AVG(r.score) AS avg_score,
                 MAX(r.score) AS top_score
          FROM exams e
          LEFT JOIN results r ON e.exam_id = r.exam_id
          GROUP BY e.exam_id";

$results = mysqli_query($conn, $query);

$examNames = [];
$avgScores = [];
$attempts = [];

while ($row = mysqli_fetch_assoc($results)) {
    $examNames[] = $row['exam_name'];
    $avgScores[] = round($row['avg_score'] ?? 0, 1);
    $attempts[] = $row['attempts'];
}

mysqli_data_seek($results, 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Insights | JSS Portal</title>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&family=Merriweather:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059;
            --bg: #f8fafc;
            --sidebar-width: 260px;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg); 
            margin: 0; color: #1e293b;
        }

        /* --- NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 80px; background: rgba(255,255,255,0.8); backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0,0,0,0.05); display: flex; align-items: center; 
            justify-content: space-between; padding: 0 40px; z-index: 1000;
        }

        .main { padding: 120px 40px 40px 40px; margin-left: var(--sidebar-width); transition: 0.3s; }

        /* --- DASHBOARD GRID --- */
        .analytics-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px; margin-top: 30px; }

        .viz-card {
            background: white; border-radius: 30px; padding: 35px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.03); border: 1px solid rgba(0,0,0,0.02);
            position: relative; overflow: hidden;
        }

        .viz-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 6px; height: 100%;
            background: var(--primary); opacity: 0.8;
        }

        /* --- PREMIUM TABLE --- */
        .table-container {
            background: white; border-radius: 30px; padding: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.03); margin-top: 40px;
        }

        .modern-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; }
        .modern-table th { 
            padding: 15px 25px; text-align: left; font-size: 11px; 
            text-transform: uppercase; letter-spacing: 1.5px; color: #94a3b8; font-weight: 800;
        }
        .modern-table td { 
            padding: 22px 25px; background: #fcfcfd; 
            transition: 0.3s; border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9;
        }
        .modern-table td:first-child { border-left: 1px solid #f1f5f9; border-radius: 20px 0 0 20px; }
        .modern-table td:last-child { border-right: 1px solid #f1f5f9; border-radius: 0 20px 20px 0; }
        
        .modern-table tr:hover td { background: #fff; transform: scale(1.01); box-shadow: 0 10px 20px rgba(0,0,0,0.02); border-color: #e2e8f0; }

        /* --- UI COMPONENTS --- */
        .score-pill {
            background: #eff6ff; color: var(--primary); padding: 8px 16px;
            border-radius: 12px; font-weight: 800; font-size: 15px; display: inline-block;
        }

        .btn-export {
            background: var(--primary); color: white; border: none; padding: 14px 28px;
            border-radius: 16px; font-weight: 700; cursor: pointer; display: flex;
            align-items: center; gap: 10px; transition: 0.3s;
        }

        .btn-export:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(26, 60, 109, 0.2); }

        .mobile-toggle {
            display: none; background: #f1f5f9; border: none; width: 45px; height: 45px;
            border-radius: 12px; cursor: pointer; font-size: 20px; color: var(--primary);
        }

        @media (max-width: 1200px) { .analytics-grid { grid-template-columns: 1fr; } }
        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 110px 20px 20px 20px; }
            .mobile-toggle { display: flex; align-items: center; justify-content: center; }
        }
    </style>
</head>
<body>

<?php include '../includes/sidebar_admin.php'; ?>

<header class="top-navbar">
    <div style="display: flex; align-items: center; gap: 20px;">
        <button class="mobile-toggle" id="menuBtn"><i class="fas fa-bars"></i></button>
        <div style="font-size: 14px; color: #64748b; font-weight: 500;">
            Intelligence / <span style="color: var(--primary); font-weight: 700;">Academic Analytics</span>
        </div>
    </div>
    <button class="btn-export" onclick="window.print()">
        <i class="fas fa-file-export"></i> Export Report
    </button>
</header>

<div class="main">
    <div style="display: flex; justify-content: space-between; align-items: flex-end;">
        <div>
            <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 34px;">Performance Insights</h1>
            <p style="color: #64748b; margin-top: 8px; font-size: 16px;">Comprehensive audit of examination trends and student proficiency.</p>
        </div>
        <div style="text-align: right;" class="d-none-mobile">
            <span style="display: block; font-size: 12px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Reporting Cycle</span>
            <span style="font-size: 18px; font-weight: 700; color: var(--accent);"><?= date('F Y') ?></span>
        </div>
    </div>

    <div class="analytics-grid">
        <div class="viz-card">
            <div style="margin-bottom: 25px;">
                <h3 style="margin: 0; font-size: 18px; color: var(--primary);">Mean Score Distribution</h3>
                <span style="font-size: 13px; color: #94a3b8;">Average percentage achieved per module</span>
            </div>
            <div style="height: 300px;">
                <canvas id="performanceChart"></canvas>
            </div>
        </div>

        <div class="viz-card" style="background: var(--primary); border: none;">
            <div style="margin-bottom: 25px;">
                <h3 style="margin: 0; font-size: 18px; color: #fff;">Engagement Overview</h3>
                <span style="font-size: 13px; color: rgba(255,255,255,0.5);">Volume of attempts across exams</span>
            </div>
            <div style="height: 300px;">
                <canvas id="participationChart"></canvas>
            </div>
        </div>
    </div>

    <div class="table-container">
        <div style="padding: 10px 25px 20px 25px; border-bottom: 1px solid #f1f5f9;">
            <h3 style="margin: 0; color: var(--primary);">Detailed Module Audit</h3>
        </div>
        <div style="overflow-x: auto;">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Module Name</th>
                        <th>Total Attempts</th>
                        <th>Mean Score</th>
                        <th>Top Performer</th>
                        <th>Health</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($results)): 
                        $health = ($row['avg_score'] > 70) ? 'Excellent' : (($row['avg_score'] > 40) ? 'Stable' : 'Critical');
                        $healthColor = ($row['avg_score'] > 70) ? '#16a34a' : (($row['avg_score'] > 40) ? '#ca8a04' : '#dc2626');
                    ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--primary); font-size: 15px;">
                                <?= htmlspecialchars($row['exam_name']) ?>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 35px; height: 35px; background: #f1f5f9; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                                        <i class="fas fa-user-edit" style="font-size: 12px;"></i>
                                    </div>
                                    <span style="font-weight: 600;"><?= $row['attempts'] ?></span>
                                </div>
                            </td>
                            <td><span class="score-pill"><?= round($row['avg_score'], 1) ?>%</span></td>
                            <td style="font-weight: 600; color: #475569;"><?= $row['top_score'] ?>%</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px; font-weight: 800; font-size: 11px; color: <?= $healthColor ?>;">
                                    <div style="width: 8px; height: 8px; border-radius: 50%; background: <?= $healthColor ?>;"></div>
                                    <?= strtoupper($health) ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // --- SIDEBAR LOGIC ---
    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.querySelector('.sidebar');
    menuBtn.addEventListener('click', () => sidebar.classList.toggle('active'));

    // --- CHART CONFIGURATION ---
    Chart.defaults.font.family = "'Outfit', sans-serif";
    Chart.defaults.color = '#94a3b8';

    // 1. Performance Bar Chart
    const perfCtx = document.getElementById('performanceChart').getContext('2d');
    const perfGradient = perfCtx.createLinearGradient(0, 0, 0, 400);
    perfGradient.addColorStop(0, '#1a3c6d');
    perfGradient.addColorStop(1, '#3b82f6');

    new Chart(perfCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($examNames) ?>,
            datasets: [{
                label: 'Avg Score %',
                data: <?= json_encode($avgScores) ?>,
                backgroundColor: perfGradient,
                borderRadius: 15,
                barThickness: 30
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, grid: { borderDash: [5, 5] } },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Participation Line Chart (Premium Look)
    const partCtx = document.getElementById('participationChart').getContext('2d');
    new Chart(partCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($examNames) ?>,
            datasets: [{
                label: 'Attempts',
                data: <?= json_encode($attempts) ?>,
                borderColor: '#c5a059',
                backgroundColor: 'rgba(197, 160, 89, 0.1)',
                borderWidth: 4,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#fff',
                pointBorderWidth: 3,
                pointRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { display: false },
                x: { ticks: { color: 'rgba(255,255,255,0.6)' }, grid: { display: false } }
            }
        }
    });
</script>
</body>
</html>