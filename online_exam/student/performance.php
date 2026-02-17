<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['student'])) {
    header("Location: ../student_login.php");
    exit;
}

$student_email = $_SESSION['student_email'];
$loginTime = date('H:i A');

/* ================= SECURE ANALYTICS FETCH ================= */
$stmt = $conn->prepare("
    SELECT r.*, e.exam_name 
    FROM results r 
    JOIN exams e ON r.exam_id = e.exam_id
    WHERE r.student_email = ? 
    ORDER BY r.exam_date ASC
");
$stmt->bind_param("s", $student_email);
$stmt->execute();
$results = $stmt->get_result();

$labels = [];
$scores = [];
$tableRows = [];

while ($row = $results->fetch_assoc()) {
    $labels[] = $row['exam_name'];
    $scores[] = (int)$row['score'];
    $tableRows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Insights | JSS Academy</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary: #0f172a;
            --accent: #c5a059;
            --surface: #ffffff;
            --bg: #f1f5f9;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg);
            color: #1e293b;
            overflow-x: hidden;
        }

        /* --- DASHBOARD HEADER --- */
        .dash-header {
            background: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .main-content { 
            margin-left: 280px; 
            padding: 40px; 
            transition: 0.3s ease-in-out; 
        }

        /* --- CARDS & UI --- */
        .glass-card {
            background: var(--surface);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(0,0,0,0.05);
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
            margin-bottom: 30px;
        }

        .chart-container { position: relative; height: 320px; width: 100%; }

        /* --- TABLE STYLE --- */
        .table-premium { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        .table-premium th { 
            font-size: 0.7rem; 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            color: #94a3b8; 
            padding: 10px 20px;
        }
        .table-premium td { 
            background: white; 
            padding: 20px; 
            border-top: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
        }
        .table-premium tr td:first-child { border-left: 1px solid #f1f5f9; border-radius: 15px 0 0 15px; }
        .table-premium tr td:last-child { border-right: 1px solid #f1f5f9; border-radius: 0 15px 15px 0; }

        .badge-mastery {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .status-pass { background: #ecfdf5; color: #059669; }
        .status-fail { background: #fef2f2; color: #dc2626; }

        /* --- MOBILE OVERLAY --- */
        #sidebarOverlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            z-index: 1050;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 20px; }
            #sidebarOverlay.active { display: block; }
        }
    </style>
</head>
<body>

<div id="sidebarOverlay"></div>

<?php include '../includes/sidebar_student.php'; ?>

<div class="dash-header">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-dark d-lg-none" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h6 class="mb-0 fw-bold"><i class="fas fa-chart-pie me-2 text-warning"></i>Performance Terminal</h6>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="badge bg-light text-dark border d-none d-md-inline-block">
            <i class="far fa-clock me-1 text-primary"></i> <?= $loginTime ?>
        </span>
    </div>
</div>

<div class="main-content">
    <div class="mb-5">
        <h2 class="fw-bold" style="font-family: 'Playfair Display', serif;">Academic Mastery</h2>
        <p class="text-muted">Tracking your progress across the JSS Academy curriculum.</p>
    </div>

    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h6 class="fw-bold mb-0">Progression Curve</h6>
            <i class="fas fa-ellipsis-h text-muted"></i>
        </div>
        <div class="chart-container">
            <canvas id="performanceChart"></canvas>
        </div>
    </div>

    <div class="glass-card">
        <h6 class="fw-bold mb-4">Historical Registry</h6>
        <div class="table-responsive">
            <table class="table-premium">
                <thead>
                    <tr>
                        <th>Exam Module</th>
                        <th>Mastery</th>
                        <th>Date Completed</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($tableRows as $row): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($row['exam_name']) ?></td>
                        <td>
                            <span class="badge-mastery <?= $row['score'] >= 40 ? 'status-pass' : 'status-fail' ?>">
                                <?= $row['score'] ?>% Proficiency
                            </span>
                        </td>
                        <td class="text-muted small">
                            <?= date('M d, Y', strtotime($row['exam_date'])) ?>
                        </td>
                        <td>
                            <a href="exam_result.php?exam_id=<?= $row['exam_id'] ?>" class="btn btn-sm btn-outline-dark rounded-pill">
                                View Report
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // --- SIDEBAR LOGIC ---
    const mobileToggle = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    if(mobileToggle) mobileToggle.addEventListener('click', toggleSidebar);
    overlay.addEventListener('click', toggleSidebar);

    // --- CHART LOGIC ---
    const ctx = document.getElementById('performanceChart').getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(197, 160, 89, 0.3)');
    gradient.addColorStop(1, 'rgba(197, 160, 89, 0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Proficiency %',
                data: <?= json_encode($scores) ?>,
                borderColor: '#c5a059',
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointBackgroundColor: '#fff',
                pointBorderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
</script>

</body>
</html>