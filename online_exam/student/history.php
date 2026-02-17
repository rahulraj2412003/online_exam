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

/* ================= SECURE DATA FETCH ================= */
$stmt = $conn->prepare("
    SELECT r.exam_id, r.score, r.exam_date, e.exam_name
    FROM results r
    JOIN exams e ON r.exam_id = e.exam_id
    WHERE r.student_email = ?
    ORDER BY r.exam_date DESC
");
$stmt->bind_param("s", $student_email);
$stmt->execute();
$results = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic History | JSS Academy</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #111827;
            --accent: #c5a059;
            --bg: #f8fafc;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg);
            color: #1e293b;
            min-height: 100vh;
            margin: 0;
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
            padding: 50px; 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
        }

        h2 { font-family: 'Playfair Display', serif; font-size: 2.5rem; color: var(--primary); }
        .section-tag {
            color: var(--accent);
            font-size: 0.75rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-weight: 800;
        }

        /* --- PROFESSIONAL TABLE --- */
        .table-card {
            background: white;
            border-radius: 24px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.03);
            border: 1px solid #e2e8f0;
            margin-top: 30px;
        }

        .custom-table { width: 100%; border-collapse: separate; border-spacing: 0 12px; }
        .custom-table th {
            color: #94a3b8;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 1.5px;
            padding: 10px 25px;
            border: none;
        }

        .custom-table td {
            background: #ffffff;
            padding: 22px 25px;
            vertical-align: middle;
            border-top: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
            transition: 0.3s;
        }

        .custom-table tr td:first-child { border-left: 1px solid #f1f5f9; border-radius: 16px 0 0 16px; }
        .custom-table tr td:last-child { border-right: 1px solid #f1f5f9; border-radius: 0 16px 16px 0; }

        .custom-table tr:hover td {
            background: #fffdf9;
            border-color: #fcebc8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        /* --- BADGES --- */
        .merit-badge {
            padding: 6px 14px;
            border-radius: 10px;
            font-size: 0.7rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .pass { background: #dcfce7; color: #166534; }
        .fail { background: #fee2e2; color: #991b1b; }

        .btn-view {
            background: var(--primary);
            color: var(--accent);
            padding: 10px 22px;
            border-radius: 12px;
            text-decoration: none !important;
            font-weight: 700;
            font-size: 0.75rem;
            transition: 0.3s;
            border: 1px solid var(--primary);
        }
        .btn-view:hover { background: var(--accent); color: white; border-color: var(--accent); }

        /* --- MOBILE SIDEBAR UTILS --- */
        #sidebarOverlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(4px);
            z-index: 1050;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0; padding: 25px; }
            #sidebarOverlay.active { display: block; }
        }
    </style>
</head>
<body>

<div id="sidebarOverlay" id="overlay"></div>

<div class="dash-header">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-dark d-lg-none" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h6 class="mb-0 fw-bold">Scholastic Records</h6>
    </div>
    <div class="user-meta d-flex gap-3">
        <div class="badge bg-light text-muted border py-2 px-3 d-none d-md-block">
            <i class="far fa-user me-2 text-warning"></i><?= $student_email ?>
        </div>
    </div>
</div>

<?php include '../includes/sidebar_student.php'; ?>

<div class="main-content">
    <span class="section-tag">Academic Archive</span>
    <h2 class="mt-2">Achievement Registry</h2>
    <p class="text-muted">Review and manage your certified assessment history.</p>

    <div class="table-card">
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Ref ID</th>
                        <th>Module Name</th>
                        <th>Date Certified</th>
                        <th>Score</th>
                        <th>Verdict</th>
                        <th class="text-end">Transcript</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($results->num_rows === 0): ?>
                    <tr><td colspan='6' class='text-center py-5 text-muted'>No academic records found in the registry.</td></tr>
                <?php else: 
                    while ($row = $results->fetch_assoc()): 
                        $isPass = ($row['score'] >= 40);
                ?>
                    <tr>
                        <td class="fw-bold" style="color: var(--accent); font-family: monospace;">#<?= str_pad($row['exam_id'], 4, '0', STR_PAD_LEFT) ?></td>
                        <td><div class="fw-bold text-dark"><?= htmlspecialchars($row['exam_name']) ?></div></td>
                        <td class="text-muted small"><i class="far fa-calendar-alt me-1"></i> <?= date('M d, Y', strtotime($row['exam_date'])) ?></td>
                        <td><span class="fw-bold" style="font-size: 1rem;"><?= round($row['score']) ?>%</span></td>
                        <td>
                            <div class="merit-badge <?= $isPass ? 'pass' : 'fail' ?>">
                                <i class="fas <?= $isPass ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                                <?= $isPass ? 'CREDIT' : 'FAIL' ?>
                            </div>
                        </td>
                        <td class="text-end">
                            <a href="exam_result.php?exam_id=<?= $row['exam_id'] ?>" class="btn-view">VIEW</a>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // --- SIDEBAR HANDLER ---
    const mobileToggle = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function toggleMenu() {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    if(mobileToggle) mobileToggle.addEventListener('click', toggleMenu);
    overlay.addEventListener('click', toggleMenu);
</script>

</body>
</html>