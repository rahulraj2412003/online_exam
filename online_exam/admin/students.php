<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

/* ================= SEARCH LOGIC ================= */
$search_val = $_GET['reg_no'] ?? "";
if ($search_val !== "") {
    $search_param = "%$search_val%";
    $stmt = $conn->prepare("SELECT * FROM students WHERE register_number LIKE ? OR name LIKE ? ORDER BY name ASC");
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM students ORDER BY student_id DESC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registry | JSS Portal</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059;
            --bg: #f0f2f5;
            --sidebar-width: 260px;
        }

        body { font-family: 'Outfit', sans-serif; background: var(--bg); margin: 0; color: #1e293b; overflow-x: hidden; }

        /* --- SIDEBAR BASE --- */
        .sidebar {
            position: fixed; top: 0; left: 0; height: 100vh; width: var(--sidebar-width);
            background: var(--primary); z-index: 1100; transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* --- TOP NAVBAR --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: rgba(255,255,255,0.9); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.08); display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; z-index: 1000; transition: 0.3s ease;
        }

        .main { padding: 110px 40px 40px 40px; margin-left: var(--sidebar-width); transition: 0.3s ease; }

        /* --- MOBILE TOGGLE --- */
        .mobile-toggle {
            display: none; background: var(--primary); color: white; border: none;
            width: 40px; height: 40px; border-radius: 10px; cursor: pointer;
            align-items: center; justify-content: center; font-size: 18px;
        }

        /* --- SEARCH AREA --- */
        .search-area {
            display: flex; justify-content: space-between; align-items: center;
            background: white; padding: 18px 25px; border-radius: 20px;
            margin-bottom: 30px; border: 1px solid rgba(0,0,0,0.02);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.04);
        }

        .search-box {
            display: flex; align-items: center; background: #f8fafc;
            border: 1px solid #e2e8f0; border-radius: 12px; padding: 0 18px; width: 450px;
        }
        .search-box input { border: none; background: transparent; padding: 14px; width: 100%; outline: none; font-size: 14px; }

        /* --- FIXED STUDENT TABLE ARCHITECTURE --- */
        .table-container { 
            width: 100%; 
            overflow-x: auto; /* Allows horizontal scroll on small screens */
            background: transparent;
            border-radius: 18px;
        }

        .student-table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0 12px; 
            min-width: 800px; /* Prevents columns from squashing too much */
        }

        .student-table th { 
            padding: 0 25px 10px; font-size: 11px; text-transform: uppercase; 
            color: #94a3b8; text-align: left; font-weight: 800; letter-spacing: 1px;
        }

        .student-table tr { background: white; transition: 0.3s; }
        
        .student-table td { 
            padding: 20px 25px; 
            vertical-align: middle;
            border-top: 1px solid #f1f5f9; 
            border-bottom: 1px solid #f1f5f9;
        }

        /* Cell Styling */
        .student-table td:first-child { border-left: 1px solid #f1f5f9; border-radius: 18px 0 0 18px; width: 50px; }
        .student-table td:last-child { border-right: 1px solid #f1f5f9; border-radius: 0 18px 18px 0; text-align: right; }

        .reg-pill { background: #eff6ff; color: var(--primary); padding: 6px 14px; border-radius: 10px; font-weight: 700; font-size: 13px; border: 1px solid #dbeafe; }
        .btn-report { background: var(--primary); color: white; padding: 10px 20px; border-radius: 12px; font-size: 13px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }
        .btn-report:hover { background: var(--accent); }

        /* --- RESPONSIVE --- */
        @media (max-width: 992px) {
            .mobile-toggle { display: flex; }
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .sidebar { left: -var(--sidebar-width); }
            .sidebar.active { left: 0; box-shadow: 20px 0 50px rgba(0,0,0,0.2); }
            .search-area { flex-direction: column; gap: 15px; align-items: stretch; }
            .search-box { width: auto; }
            .nav-date { display: none; }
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
            Administration / <span style="color: var(--primary); font-weight: 700;">Registry</span>
        </div>
    </div>
    <div class="nav-date" style="font-size: 14px; font-weight: 600; color: var(--primary);">
        <i class="far fa-calendar-alt me-2"></i> <?= date('D, d M Y') ?>
    </div>
</header>

<div class="main">
    <div style="margin-bottom: 35px;">
        <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 28px;">Student Registry</h1>
        <p style="color: #64748b; margin: 5px 0 0 0;">Manage and audit student performance profiles.</p>
    </div>

    <div class="search-area">
        <form method="get" class="search-box">
            <i class="fas fa-search" style="color: #94a3b8;"></i>
            <input type="text" name="reg_no" placeholder="Search Registration or Name..." value="<?= htmlspecialchars($search_val) ?>">
        </form>
        <div style="font-size: 13px; color: #64748b; font-weight: 500;">
            Total Active: <span style="color: var(--accent); font-weight: 700;"><?= $result->num_rows ?></span>
        </div>
    </div>

    <div class="table-container">
        <table class="student-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Registration</th>
                    <th>Student Name</th>
                    <th>Contact Email</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): $count = 1; while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td style="color: #94a3b8; font-weight: 700;"><?= sprintf("%02d", $count++) ?></td>
                        <td><span class="reg-pill"><?= $row['register_number'] ?></span></td>
                        <td style="font-weight: 700; color: var(--primary);"><?= htmlspecialchars($row['name']) ?></td>
                        <td style="color: #64748b; font-size: 14px;"><?= htmlspecialchars($row['email']) ?></td>
                        <td style="text-align: right;">
                            <a href="student_report.php?student_id=<?= $row['student_id'] ?>" class="btn-report">
                                <i class="fas fa-file-invoice"></i> Report
                            </a>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding: 80px; background: white; border-radius: 20px;">
                            <i class="fas fa-user-slash fa-2x" style="color: #e2e8f0; display: block; margin-bottom: 15px;"></i>
                            <span style="color: #94a3b8;">No matching student records found.</span>
                        </td>
                    </tr>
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
                menuBtn.querySelector('i').classList.add('fa-bars');
                menuBtn.querySelector('i').classList.remove('fa-times');
            }
        }
    });
</script>

</body>
</html>