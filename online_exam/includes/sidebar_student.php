<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<style>
    .sidebar {
        width: 280px;
        height: 100vh;
        background: #0f172a; /* Midnight Blue-Black */
        position: fixed;
        left: 0;
        top: 0;
        z-index: 1100;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        display: flex;
        flex-direction: column;
        border-right: 1px solid rgba(255, 255, 255, 0.05);
    }

    .sidebar-header {
        padding: 40px 20px;
        text-align: center;
    }

    .logo-box {
        width: 55px;
        height: 55px;
        background: linear-gradient(135deg, #c5a059 0%, #9a7b41 100%);
        margin: 0 auto 15px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #0f172a;
        font-size: 1.6rem;
        box-shadow: 0 10px 20px rgba(197, 160, 98, 0.2);
    }

    .sidebar-header h6 {
        color: white;
        font-weight: 800;
        letter-spacing: 3px;
        font-size: 0.8rem;
        margin: 0;
        text-transform: uppercase;
    }

    .nav-label {
        color: #475569;
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 2px;
        padding: 0 25px;
        margin: 20px 0 10px;
    }

    .nav-links {
        list-style: none;
        padding: 0 15px;
        margin: 0;
        flex-grow: 1;
        overflow-y: auto;
    }

    .nav-links li { margin-bottom: 5px; }

    .nav-links a {
        color: #94a3b8;
        text-decoration: none;
        display: flex;
        align-items: center;
        padding: 12px 20px;
        border-radius: 12px;
        transition: 0.3s;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .nav-links li.active a {
        background: rgba(197, 160, 89, 0.1);
        color: #c5a059;
        font-weight: 600;
    }

    .nav-links a:hover:not(.active) {
        background: rgba(255, 255, 255, 0.03);
        color: white;
        transform: translateX(5px);
    }

    .nav-links a i { 
        margin-right: 12px; 
        width: 20px; 
        text-align: center; 
        font-size: 1rem;
    }

    .live-dot {
        width: 6px;
        height: 6px;
        background: #10b981;
        border-radius: 50%;
        margin-left: auto;
        box-shadow: 0 0 10px #10b981;
    }

    .sidebar-footer {
        padding: 20px;
        background: rgba(0,0,0,0.15);
    }

    .logout-card {
        background: rgba(239, 68, 68, 0.05);
        padding: 12px;
        border-radius: 12px;
        text-align: center;
        border: 1px solid rgba(239, 68, 68, 0.15);
        transition: 0.3s;
    }

    .logout-card a { 
        color: #f87171; 
        text-decoration: none; 
        font-weight: 700; 
        font-size: 0.8rem; 
        display: block;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .logout-card:hover { 
        background: #ef4444; 
        border-color: #ef4444;
    }
    
    .logout-card:hover a { color: white; }

    /* Custom Scrollbar for Sidebar */
    .nav-links::-webkit-scrollbar { width: 4px; }
    .nav-links::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.05); border-radius: 10px; }

    @media (max-width: 992px) {
        .sidebar { left: -280px; }
        .sidebar.active { left: 0; }
    }
</style>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-box"><i class="fas fa-shield-halved"></i></div>
        <h6>JSS Academy</h6>
    </div>

    <div class="nav-label">Main Console</div>
    <ul class="nav-links">
        <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fas fa-grid-2"></i> Dashboard
                <div class="live-dot"></div>
            </a>
        </li>
        
        <div class="nav-label">Academic Center</div>
        <li class="<?= $currentPage == 'performance.php' ? 'active' : '' ?>">
            <a href="performance.php"><i class="fas fa-chart-line"></i> Performance</a>
        </li>
        <li class="<?= $currentPage == 'history.php' ? 'active' : '' ?>">
            <a href="history.php"><i class="fas fa-calendar-check"></i> Exam History</a>
        </li>
        

        <div class="nav-label">Personalization</div>
        <li class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <a href="profile.php"><i class="fas fa-user-shield"></i> Identity Settings</a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="logout-card">
            <a href="../logout.php">
                <i class="fas fa-power-off me-2"></i>End Session
            </a>
        </div>
    </div>
</div>