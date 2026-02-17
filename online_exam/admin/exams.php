<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$today = date('Y-m-d');

/* ================= DELETE LOGIC ================= */
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM results WHERE exam_id='$delete_id'"));
    
    if ($check['c'] > 0) {
        $_SESSION['error'] = "Action Blocked: Student data exists for this record.";
    } else {
        mysqli_query($conn, "DELETE FROM exam_questions WHERE exam_id='$delete_id'");
        mysqli_query($conn, "DELETE FROM exams WHERE exam_id='$delete_id'");
        $_SESSION['success'] = "Registry record purged successfully.";
    }
    header("Location: exams.php");
    exit;
}

$exams = mysqli_query($conn, "SELECT e.*, (SELECT COUNT(*) FROM results r WHERE r.exam_id = e.exam_id) AS attempts FROM exams e ORDER BY e.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Hub | JSS Academic</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

        /* --- NAVIGATION LAYOUT --- */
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

        /* --- BENTO GRID & CARDS --- */
        .hub-header { margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center; }
        .hub-header h1 { font-family: 'Merriweather', serif; font-size: 32px; color: var(--primary); margin: 0; }

        .bento-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .exam-card {
            background: white; border-radius: 24px; padding: 25px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex; flex-direction: column; justify-content: space-between;
            min-height: 220px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
            border: 1px solid transparent; text-decoration: none; color: inherit;
        }

        .exam-card:hover { transform: translateY(-10px); box-shadow: 0 20px 25px -5px rgba(26, 60, 109, 0.1); border-color: var(--accent); }

        .status-dot { padding: 5px 12px; border-radius: 50px; font-size: 10px; font-weight: 700; display: flex; align-items: center; gap: 5px; }
        .status-dot.active { background: #dcfce7; color: #166534; }
        .status-dot.locked { background: #f1f5f9; color: #475569; }
        .status-dot.expired { background: #fee2e2; color: #991b1b; }

        .exam-name { font-size: 20px; font-weight: 700; color: var(--primary); margin: 10px 0; }
        
        .card-stats { margin-top: 20px; padding-top: 15px; border-top: 1px solid #f1f5f9; display: flex; gap: 20px; }
        .stat-val { display: block; font-size: 18px; font-weight: 700; color: var(--primary); }
        .stat-lbl { font-size: 10px; text-transform: uppercase; color: #94a3b8; }

        .card-actions { margin-top: 20px; display: flex; gap: 10px; }
        .btn-round { flex: 1; padding: 12px; border-radius: 14px; text-align: center; text-decoration: none; font-size: 12px; font-weight: 600; transition: 0.2s; }
        .btn-prime { background: var(--primary); color: white; }
        .btn-outline { border: 1.5px solid #e2e8f0; color: #64748b; }
        .btn-danger { color: #ef4444; border: 1.5px solid #fee2e2; }
        .btn-danger:hover { background: #ef4444; color: white; }

        /* --- MOBILE RESPONSIVE --- */
        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            /* Sidebar hidden logic handled by your sidebar_admin.php - typically left: -260px */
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
        <div style="font-size: 13px; color: #64748b; font-weight: 500;" class="d-none-mobile">
            JSS Academic / <span style="color: var(--primary); font-weight: 700;">Exam Registry</span>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 12px;">
        <div style="text-align: right;" class="d-none-mobile">
            <div style="font-size: 13px; font-weight: 700; color: var(--primary);">Admin User</div>
            <div style="font-size: 10px; color: var(--accent); text-transform: uppercase; font-weight: 800;">Super Administrator</div>
        </div>
        <div style="width: 42px; height: 42px; background: var(--primary); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; border: 2px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <i class="fas fa-user-shield"></i>
        </div>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div class="hub-header">
            <div>
                <h1>Exam Hub</h1>
                <p style="color: #64748b; margin: 5px 0 0 0;">Manage and monitor academic assessment modules.</p>
            </div>
            <a href="schedule_exam.php" style="background: linear-gradient(135deg, #1a3c6d 0%, #2c5282 100%); color: white; padding: 14px 28px; border-radius: 16px; text-decoration: none; font-weight: 600; box-shadow: 0 4px 15px rgba(26,60,109,0.2); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-plus-circle"></i> Create New
            </a>
        </div>

        <div class="bento-grid">
            <a href="schedule_exam.php" class="exam-card" style="border: 2px dashed #cbd5e0; background: transparent; justify-content: center; align-items: center; color: #94a3b8;">
                <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                <span style="font-weight: 700; font-size: 16px;">Add Assessment</span>
            </a>

            <?php while ($row = mysqli_fetch_assoc($exams)): 
                $hasAttempts = $row['attempts'] > 0;
                $isExpired = $today > $row['end_date'];
                $isLocked = ($hasAttempts || $isExpired);
                
                $statusLabel = $row['status'] == 'active' ? 'Live' : 'Draft';
                $statusClass = $row['status'] == 'active' ? 'active' : 'locked';
                if($isExpired) { $statusLabel = "Expired"; $statusClass = "expired"; }
            ?>
            <div class="exam-card">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 11px; font-weight: 800; color: var(--accent); letter-spacing: 1px;">MOD-<?= $row['exam_id'] ?></span>
                        <span class="status-dot <?= $statusClass ?>">
                            <i class="fas fa-circle" style="font-size: 6px;"></i> <?= $statusLabel ?>
                        </span>
                    </div>
                    
                    <div class="exam-name"><?= htmlspecialchars($row['exam_name']) ?></div>
                    
                    <div style="font-size: 13px; color: #64748b; display: flex; gap: 15px;">
                        <span><i class="far fa-calendar-alt me-1" style="color: var(--accent);"></i> <?= date('d M, Y', strtotime($row['start_date'])) ?></span>
                        <span><i class="far fa-clock me-1" style="color: var(--accent);"></i> <?= $row['duration'] ?>m</span>
                    </div>

                    <div class="card-stats">
                        <div class="stat-item">
                            <span class="stat-val"><?= $row['attempts'] ?></span>
                            <span class="stat-lbl">Students</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-val"><?= date('h:i A', strtotime($row['start_time'])) ?></span>
                            <span class="stat-lbl">Time</span>
                        </div>
                    </div>
                </div>

                <div class="card-actions">
                    <?php if (!$isLocked): ?>
                        <a href="manage_questions.php?exam_id=<?= $row['exam_id'] ?>" class="btn-round btn-prime">Questions</a>
                        <a href="edit_exam.php?exam_id=<?= $row['exam_id'] ?>" class="btn-round btn-outline"><i class="fas fa-pen"></i></a>
                        <a href="javascript:void(0)" onclick="confirmDelete(<?= $row['exam_id'] ?>)" class="btn-round btn-danger"><i class="fas fa-trash"></i></a>
                    <?php else: ?>
                        <a href="exam_view.php?exam_id=<?= $row['exam_id'] ?>" class="btn-round btn-prime" style="flex: 2;">View Analytics</a>
                        <div class="btn-round btn-outline" style="cursor: not-allowed; opacity: 0.5;"><i class="fas fa-lock"></i></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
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

    // Close menu if window is resized to desktop width
    window.addEventListener('resize', () => {
        if (window.innerWidth > 992) {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        }
    });

    // --- DELETE CONFIRMATION ---
    function confirmDelete(id) {
        Swal.fire({
            title: 'Delete Module?',
            text: "All questions linked to this exam will be removed.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Purge it'
        }).then((result) => {
            if (result.isConfirmed) { window.location.href = 'exams.php?delete_id=' + id; }
        })
    }

    <?php if(isset($_SESSION['success'])): ?>
        Swal.fire({ icon: 'success', title: 'Action Successful', text: '<?= $_SESSION['success'] ?>', timer: 2500, showConfirmButton: false });
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        Swal.fire({ icon: 'error', title: 'Action Denied', text: '<?= $_SESSION['error'] ?>' });
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
</script>

</body>
</html>