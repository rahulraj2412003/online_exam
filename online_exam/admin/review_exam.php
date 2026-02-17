<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$exam_id = $_GET['exam_id'] ?? null;
if (!$exam_id) {
    header("Location: exams.php");
    exit;
}

/* FETCH EXAM DETAILS */
$exam_query = mysqli_query($conn, "SELECT * FROM exams WHERE exam_id='$exam_id'");
$exam = mysqli_fetch_assoc($exam_query);

if (!$exam) {
    header("Location: exams.php");
    exit;
}

/* FETCH ALL QUESTIONS */
$questions_query = mysqli_query($conn, "SELECT * FROM exam_questions WHERE exam_id='$exam_id' ORDER BY exam_question_id ASC");

/* CHECK ATTEMPTS FOR LOCK STATUS */
$attempts_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM results WHERE exam_id='$exam_id'"));
$total_attempts = $attempts_res['c'];
$is_locked = ($total_attempts > 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review: <?= htmlspecialchars($exam['exam_name']) ?> | JSS Academic</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { 
            --primary: #1a3c6d; 
            --accent: #c5a059;
            --bg: #f0f2f5;
            --sidebar-width: 260px;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg); 
            margin: 0; color: #1e293b;
        }

        /* --- UNIFIED TOP NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: rgba(255,255,255,0.9); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.08);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; z-index: 1000;
        }

        .main { 
            padding: 110px 40px 40px 40px; 
            margin-left: var(--sidebar-width); 
            transition: 0.3s ease; 
        }

        /* --- META INFO GRID --- */
        .meta-grid { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px; 
            margin-bottom: 40px; 
        }
        .meta-card { 
            background: white; padding: 20px; border-radius: 18px; 
            border: 1px solid rgba(0,0,0,0.02); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
        }
        .meta-label { font-size: 10px; text-transform: uppercase; color: #94a3b8; font-weight: 800; display: block; margin-bottom: 8px; letter-spacing: 1px; }
        .meta-value { font-size: 15px; color: var(--primary); font-weight: 700; display: flex; align-items: center; gap: 8px; }

        /* --- QUESTION CARDS --- */
        .question-review-card { 
            background: white; border-radius: 24px; padding: 35px; 
            margin-bottom: 30px; border: 1px solid rgba(0,0,0,0.02);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.04);
        }
        
        .q-header { display: flex; align-items: flex-start; gap: 20px; margin-bottom: 25px; }
        .q-num { 
            background: var(--primary); color: white; min-width: 36px; height: 36px; 
            border-radius: 12px; display: flex; align-items: center; 
            justify-content: center; font-weight: 700; font-size: 14px;
        }
        .q-text { font-size: 17px; font-weight: 500; color: #1e293b; line-height: 1.6; }

        /* --- OPTIONS GRID --- */
        .option-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .opt { 
            padding: 16px 20px; border-radius: 14px; border: 1px solid #f1f5f9; 
            font-size: 14px; color: #64748b; background: #fcfcfd;
            display: flex; align-items: center; gap: 12px; transition: 0.2s;
        }
        .opt strong { color: #cbd5e1; font-weight: 800; }
        
        .opt.correct { 
            background: #f0fdf4; border-color: #bbf7d0; color: #166534; 
            font-weight: 600;
        }
        .opt.correct strong { color: #22c55e; }
        .opt.correct::after { 
            content: '\f058'; font-family: 'Font Awesome 6 Free'; font-weight: 900; 
            margin-left: auto; color: #22c55e; 
        }

        /* --- NOTICES & BTNS --- */
        .lock-notice { 
            background: #fef2f2; border: 1px solid #fee2e2; color: #991b1b; 
            padding: 20px; border-radius: 16px; margin-bottom: 30px; 
            display: flex; align-items: center; gap: 15px; font-size: 14px;
        }

        .btn-edit {
            background: var(--primary); color: white; padding: 12px 24px;
            border-radius: 12px; text-decoration: none; font-weight: 700;
            font-size: 14px; display: inline-flex; align-items: center; gap: 8px;
            transition: 0.3s;
        }
        .btn-edit:hover { background: #122b50; transform: translateY(-2px); }

        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .meta-grid { grid-template-columns: repeat(2, 1fr); }
            .option-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<header class="top-navbar">
    <div style="display: flex; align-items: center; gap: 15px;">
        <a href="exams.php" style="color: var(--primary); text-decoration: none;"><i class="fas fa-chevron-left"></i></a>
        <div style="font-size: 13px; color: #64748b; font-weight: 500;">
            Exams / <span style="color: var(--primary); font-weight: 700;">Final Review</span>
        </div>
    </div>
    <div style="display: flex; gap: 12px;">
        <?php if (!$is_locked): ?>
            <a href="manage_questions.php?exam_id=<?= $exam_id ?>" class="btn-edit">
                <i class="fas fa-pen-nib"></i> Modify Content
            </a>
        <?php endif; ?>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div style="margin-bottom: 35px;">
            <h1 style="font-family: 'Merriweather'; color: var(--primary); margin: 0; font-size: 28px;">
                <?= htmlspecialchars($exam['exam_name']) ?>
            </h1>
            <p style="color: #64748b; margin: 5px 0 0 0;">Verification panel for academic assessment questionnaire.</p>
        </div>

        <?php if ($is_locked): ?>
        <div class="lock-notice">
            <i class="fas fa-lock fa-lg"></i>
            <div>
                <strong>Records Finalized:</strong> This exam has <?= $total_attempts ?> recorded attempts. Direct editing is prohibited to maintain academic integrity.
                <a href="republish.php?exam_id=<?= $exam_id ?>" style="color: #991b1b; font-weight: 800; margin-left: 10px; text-decoration: underline;">Duplicate to Edit</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="meta-grid">
            <div class="meta-card">
                <span class="meta-label">Total Time</span>
                <span class="meta-value"><i class="far fa-clock"></i> <?= $exam['duration'] ?> Minutes</span>
            </div>
            <div class="meta-card">
                <span class="meta-label">Schedule Date</span>
                <span class="meta-value"><i class="far fa-calendar-alt"></i> <?= date('d M, Y', strtotime($exam['start_date'])) ?></span>
            </div>
            <div class="meta-card">
                <span class="meta-label">Pool Size</span>
                <span class="meta-value"><i class="fas fa-list-ol"></i> <?= mysqli_num_rows($questions_query) ?> Items</span>
            </div>
            <div class="meta-card">
                <span class="meta-label">System Visibility</span>
                <span class="meta-value">
                    <i class="fas fa-circle" style="font-size: 8px; color: <?= $exam['status'] == 'active' ? '#22c55e' : '#94a3b8' ?>;"></i>
                    <?= strtoupper($exam['status']) ?>
                </span>
            </div>
        </div>

        <h3 style="font-family: 'Merriweather'; color: #475569; margin-bottom: 25px; font-size: 18px;">Questionnaire Audit</h3>

        <?php 
        $count = 1;
        if (mysqli_num_rows($questions_query) > 0): 
            while($q = mysqli_fetch_assoc($questions_query)): 
        ?>
            <div class="question-review-card">
                <div class="q-header">
                    <span class="q-num"><?= $count++ ?></span>
                    <span class="q-text"><?= htmlspecialchars($q['question']) ?></span>
                </div>

                <div class="option-grid">
                    <div class="opt <?= $q['correct_option'] == 'A' ? 'correct' : '' ?>">
                        <strong>A</strong> <span><?= htmlspecialchars($q['option_a']) ?></span>
                    </div>
                    <div class="opt <?= $q['correct_option'] == 'B' ? 'correct' : '' ?>">
                        <strong>B</strong> <span><?= htmlspecialchars($q['option_b']) ?></span>
                    </div>
                    <div class="opt <?= $q['correct_option'] == 'C' ? 'correct' : '' ?>">
                        <strong>C</strong> <span><?= htmlspecialchars($q['option_c']) ?></span>
                    </div>
                    <div class="opt <?= $q['correct_option'] == 'D' ? 'correct' : '' ?>">
                        <strong>D</strong> <span><?= htmlspecialchars($q['option_d']) ?></span>
                    </div>
                </div>
            </div>
        <?php 
            endwhile; 
        else: 
        ?>
            <div style="text-align:center; padding:80px; background: white; border-radius:24px; border: 2px dashed #e2e8f0;">
                <i class="fas fa-file-circle-exclamation fa-3x" style="color:#cbd5e0; margin-bottom:20px;"></i>
                <h4 style="color:#94a3b8; margin:0;">Questionnaire is empty</h4>
                <p style="color:#cbd5e1; font-size:14px; margin-top:5px;">Please use the modify mode to add questions.</p>
                <?php if (!$is_locked): ?>
                <a href="manage_questions.php?exam_id=<?= $exam_id ?>" class="btn-edit" style="margin-top: 20px;">
                    <i class="fas fa-plus"></i> Begin Entry
                </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>