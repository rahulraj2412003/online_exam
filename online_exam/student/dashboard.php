<?php
include '../includes/auth_student.php'; 
include '../includes/db.php';

$today = date('Y-m-d');
$loginTime = date('H:i A'); // Real-time login display

// KPI Logic
$stmt_count = $conn->prepare("SELECT COUNT(*) as c FROM results WHERE student_email = ?");
$stmt_count->bind_param("s", $student_email);
$stmt_count->execute();
$totalAttempts = $stmt_count->get_result()->fetch_assoc()['c'];

$stmt_avg = $conn->prepare("SELECT AVG(score) as a FROM results WHERE student_email = ?");
$stmt_avg->bind_param("s", $student_email);
$stmt_avg->execute();
$avgScore = $stmt_avg->get_result()->fetch_assoc()['a'] ?? 0;

$exams = $conn->query("SELECT * FROM exams ORDER BY start_date ASC, status DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Terminal | JSS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #1a3c6d;
            --accent: #c5a059;
            --bg: #f8fafc;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg);
            color: #1e293b;
            min-height: 100vh;
            margin: 0;
        }

        /* --- DASHBOARD HEADER --- */
        .dash-header {
            background: white;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .user-meta { display: flex; align-items: center; gap: 20px; }
        .meta-pill { 
            background: #f1f5f9; padding: 6px 15px; border-radius: 50px; 
            font-size: 0.8rem; font-weight: 600; color: #64748b;
        }

        .main-content { margin-left: 280px; padding: 40px; transition: 0.3s; }

        /* --- CREATIVE WELCOME CARD --- */
        .hero-card {
            background: #1a3c6d;
            background: linear-gradient(135deg, #1a3c6d 0%, #0f172a 100%);
            border-radius: 30px;
            padding: 60px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(26, 60, 109, 0.4);
            margin-bottom: 40px;
        }
        .hero-card::before {
            content: ""; position: absolute; top: -50px; right: -50px;
            width: 300px; height: 300px; background: rgba(197, 160, 89, 0.1);
            border-radius: 50%;
        }
        .hero-card h1 { font-family: 'Playfair Display', serif; font-size: 3rem; margin-bottom: 10px; }
        .hero-card p { font-size: 1.1rem; opacity: 0.8; max-width: 500px; }
        
        .hero-badge {
            position: absolute; bottom: 40px; right: 40px;
            background: rgba(255,255,255,0.1); backdrop-filter: blur(10px);
            padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        /* --- KPI STYLES --- */
        .kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 40px; }
        .kpi-box {
            background: white; border-radius: 24px; padding: 25px;
            border: 1px solid #f1f5f9; display: flex; align-items: center; gap: 20px;
            transition: 0.3s;
        }
        .kpi-box:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); }
        .kpi-icon-circle {
            width: 60px; height: 60px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
        }

        /* --- MODULE ROWS --- */
        .module-item {
            background: white; border-radius: 20px; padding: 25px;
            margin-bottom: 15px; display: flex; align-items: center;
            border-left: 5px solid transparent; transition: 0.3s;
        }
        .module-item:hover { border-left-color: var(--accent); background: #fff; box-shadow: 0 10px 20px rgba(0,0,0,0.03); }

        .btn-launch {
            background: var(--primary); color: white; border: none;
            padding: 10px 30px; border-radius: 12px; font-weight: 700;
        }

        #menuBtn {
            display: none; background: var(--primary); color: white;
            border: none; padding: 10px; border-radius: 8px;
        }

        .sidebar-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.4); z-index: 1050; display: none;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 20px; }
            .dash-header { padding: 15px 20px; }
            #menuBtn { display: block; }
            .kpi-grid { grid-template-columns: 1fr; }
            .hero-card { padding: 40px 30px; }
            .hero-card h1 { font-size: 2rem; }
            .hero-badge { display: none; }
            .module-item { flex-direction: column; text-align: center; gap: 15px; }
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="overlay"></div>

<div class="dash-header">
    <div class="d-flex align-items-center gap-3">
        <button id="menuBtn"><i class="fas fa-bars"></i></button>
        <h5 class="mb-0 fw-bold d-none d-md-block" style="color: var(--primary)">Registry Overview</h5>
    </div>
    <div class="user-meta">
        <div class="meta-pill"><i class="far fa-user me-2"></i><?= $student_email ?></div>
        <div class="meta-pill d-none d-sm-block"><i class="far fa-clock me-2"></i>Access: <?= $loginTime ?></div>
    </div>
</div>

<?php include '../includes/sidebar_student.php'; ?>

<div class="main-content">
    <div class="hero-card">
        <p class="text-uppercase fw-bold mb-2" style="letter-spacing: 3px; color: var(--accent); font-size: 0.75rem;">Global Standard Academic</p>
        <h1>Welcome, <br><span style="color: var(--accent)"><?= htmlspecialchars(explode(' ', $student_name)[0]) ?>.</span></h1>
        <p>Your curriculum is updated and ready. You have <?= $exams->num_rows ?> assessments pending in your registry.</p>
        
        <div class="hero-badge">
            <h2 class="mb-0 fw-bold"><?= $totalAttempts ?></h2>
            <small class="text-uppercase fw-bold" style="font-size: 0.6rem; letter-spacing: 1px;">Modules Cleared</small>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-box">
            <div class="kpi-icon-circle" style="background: #eff6ff; color: #3b82f6;"><i class="fas fa-book-open"></i></div>
            <div>
                <small class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Enrolled Items</small>
                <h4 class="mb-0 fw-bold"><?= $exams->num_rows ?></h4>
            </div>
        </div>
        <div class="kpi-box">
            <div class="kpi-icon-circle" style="background: #fffbeb; color: #d97706;"><i class="fas fa-bolt"></i></div>
            <div>
                <small class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Mean Grade</small>
                <h4 class="mb-0 fw-bold"><?= round($avgScore, 1) ?>%</h4>
            </div>
        </div>
        <div class="kpi-box">
            <div class="kpi-icon-circle" style="background: #f0fdf4; color: #22c55e;"><i class="fas fa-check-double"></i></div>
            <div>
                <small class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Status</small>
                <h4 class="mb-0 fw-bold" style="color: #22c55e;">Active</h4>
            </div>
        </div>
    </div>

    <h6 class="fw-bold mb-4" style="color: var(--primary); letter-spacing: 1px;">AVAILABLE ASSESSMENT TERMINALS</h6>

    <?php while ($exam = $exams->fetch_assoc()): 
        $e_id = $exam['exam_id'];
        $stmt_check = $conn->prepare("SELECT 1 FROM results WHERE student_email = ? AND exam_id = ? LIMIT 1");
        $stmt_check->bind_param("si", $student_email, $e_id);
        $stmt_check->execute();
        $hasAttempted = $stmt_check->get_result()->num_rows > 0;
        $isOpen = (!$hasAttempted && $exam['status'] == 'active' && $today <= $exam['end_date']);
    ?>
    <div class="module-item">
        <div style="min-width: 60px; height: 60px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 15px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
            <span style="font-size: 0.6rem; font-weight: 800; color: var(--accent);"><?= date('M', strtotime($exam['start_date'])) ?></span>
            <span style="font-size: 1.2rem; font-weight: 800; color: var(--primary); line-height: 1;"><?= date('d', strtotime($exam['start_date'])) ?></span>
        </div>
        
        <div class="flex-grow-1 px-md-4">
            <h5 class="mb-1 fw-bold"><?= htmlspecialchars($exam['exam_name']) ?></h5>
            <small class="text-muted"><i class="far fa-clock me-1"></i> Allocated Time: <?= $exam['duration'] ?> Minutes</small>
        </div>

        <div class="me-md-5">
            <?php if ($hasAttempted): ?>
                <span class="badge bg-secondary rounded-pill px-3 py-2">ATTEMPTED</span>
            <?php elseif ($isOpen): ?>
                <span class="badge bg-success rounded-pill px-3 py-2">READY</span>
            <?php else: ?>
                <span class="badge bg-light text-dark rounded-pill px-3 py-2">LOCKED</span>
            <?php endif; ?>
        </div>

        <div>
            <?php if ($isOpen): ?>
                <button onclick="confirmEntry(<?= $e_id ?>, '<?= $exam['exam_name'] ?>')" class="btn-launch">ENTER EXAM</button>
            <?php else: ?>
                <button class="btn btn-light disabled rounded-pill px-4"><i class="fas fa-lock"></i></button>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<script>
    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');

    menuBtn.addEventListener('click', () => {
        sidebar.classList.toggle('active');
        overlay.style.display = 'block';
    });

    overlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        overlay.style.display = 'none';
    });

    function confirmEntry(id, name) {
        Swal.fire({
            title: 'Initialize Exam?',
            text: "You are starting: " + name,
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#1a3c6d',
            confirmButtonText: 'Start Terminal'
        }).then((result) => {
            if (result.isConfirmed) window.location.href = 'start_exam.php?exam_id=' + id;
        });
    }
</script>

</body>
</html>