<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexExam OS | Academic Intelligence Portal</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-cyan: #00d2ff;
            --admin-purple: #a855f7;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.1);
            --bg-dark: #020408;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg-dark);
            color: white;
            min-height: 100vh;
            overflow-x: hidden;
        }

        #canvas-container {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 1;
            background: radial-gradient(circle at 30% 50%, #0a192f 0%, #020408 100%);
        }

        /* --- MOBILE FIRST LAYOUT (Default) --- */
        .landing-wrapper {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column; /* Stacked for mobile */
            width: 100%;
            min-height: 100vh;
        }

        .hero-section {
            padding: 80px 10% 40px 10%;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .hero-section h2 {
            font-size: 10px;
            letter-spacing: 4px;
            color: var(--primary-cyan);
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        .hero-section h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .hero-section p {
            font-size: 1rem;
            color: rgba(255,255,255,0.6);
            max-width: 500px;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .hero-stats {
            display: flex;
            gap: 15px;
            width: 100%;
            max-width: 400px;
        }

        .stat-badge {
            flex: 1;
            padding: 15px;
            background: var(--glass);
            border-radius: 15px;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(5px);
            text-align: center;
        }

        .action-center {
            padding: 20px 20px 80px 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .portal-card {
            width: 100%;
            max-width: 400px;
            padding: 40px 30px;
            background: var(--glass);
            backdrop-filter: blur(30px);
            border: 1px solid var(--glass-border);
            border-radius: 30px;
            text-align: center;
        }

        /* --- BUTTONS & UI --- */
        .btn-group { display: flex; flex-direction: column; gap: 15px; margin-top: 25px; }
        .btn {
            padding: 18px 25px;
            text-decoration: none;
            color: white;
            font-weight: 600;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            transition: 0.3s;
        }
        .btn-student { background: var(--primary-cyan); color: #000; border: none; }
        .btn-student:hover { background: #fff; transform: translateY(-3px); }
        
        .divider {
            display: flex; align-items: center; gap: 10px;
            margin: 10px 0; font-size: 10px; color: #444; letter-spacing: 2px;
        }
        .divider::after, .divider::before { content: ""; flex: 1; height: 1px; background: var(--glass-border); }

        /* --- LAPTOP/DESKTOP VIEW (992px and up) --- */
        @media (min-width: 992px) {
            .landing-wrapper {
                flex-direction: row; /* Side-by-side for laptops */
                overflow: hidden;
            }

            .hero-section {
                flex: 1.2;
                text-align: left;
                align-items: flex-start;
                padding: 0 8% 0 10%;
            }

            .hero-section h1 { font-size: 4.5rem; }
            .hero-section p { margin-left: 0; }

            .action-center {
                flex: 0.8;
                height: 100vh;
                padding: 0;
                align-items: center;
                background: rgba(0, 0, 0, 0.1);
                border-left: 1px solid var(--glass-border);
            }

            .portal-card {
                padding: 50px 40px;
                border-radius: 40px;
            }
            
            .hero-stats { width: auto; }
        }
    </style>
</head>
<body>

    <div id="canvas-container"></div>

    <div class="landing-wrapper">
        <section class="hero-section">
            <h2>Next-Gen Examination Framework</h2>
            <h1>Elevate Your<br><span style="color: var(--primary-cyan)">Potential.</span></h1>
            <p>A unified intelligence portal for seamless examinations and futuristic analytics.</p>
            
            <div class="hero-stats">
                <div class="stat-badge">
                    <h4 style="color: var(--primary-cyan)">100%</h4>
                    <small style="font-size: 9px; opacity: 0.5;">SECURE</small>
                </div>
                <div class="stat-badge">
                    <h4 style="color: var(--primary-cyan)">LIVE</h4>
                    <small style="font-size: 9px; opacity: 0.5;">ANALYTICS</small>
                </div>
            </div>
        </section>

        <section class="action-center">
            <div class="portal-card">
                <div class="card-header">
                    <i class="fas fa-microchip" style="font-size: 2.5rem; color: var(--primary-cyan); margin-bottom: 10px;"></i>
                    <h3>Gateway</h3>
                </div>

                <div class="btn-group">
                    <a href="student_login.php" class="btn btn-student">
                        <span>Candidate Login</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="student_register.php" class="btn">
                        <span style="color: var(--primary-cyan)">Create Account</span>
                        <i class="fas fa-user-plus"></i>
                    </a>
                    <div class="divider">ADMINISTRATION</div>
                    <a href="admin_login.php" class="btn" style="opacity: 0.7; font-size: 13px;">
                        <span>System Terminal</span>
                        <i class="fas fa-shield-halved"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script>
        // (Existing Three.js background script goes here)
        // Note: For brevity, I'm omitting the full script repetition, 
        // but you should keep the script from the previous message.
    </script>
</body>
</html>