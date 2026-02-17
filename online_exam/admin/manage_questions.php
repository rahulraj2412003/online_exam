<?php
session_start();
include '../includes/db.php';

/* ================= AUTH CHECK ================= */
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$exam_id = $_GET['exam_id'] ?? null;
$qno = isset($_GET['qno']) ? (int)$_GET['qno'] : 1;

if (!$exam_id) { header("Location: exams.php"); exit; }

/* ================= INITIALIZE BUFFER (Session Persistence) ================= */
// This allows editing the whole exam as a "draft" before committing
if (!isset($_SESSION['edit_buffer'][$exam_id])) {
    $res = mysqli_query($conn, "SELECT * FROM exam_questions WHERE exam_id='$exam_id' ORDER BY exam_question_id ASC");
    $buffer = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $buffer[] = $row;
    }
    $_SESSION['edit_buffer'][$exam_id] = $buffer;
}

$exam_query = mysqli_query($conn, "SELECT * FROM exams WHERE exam_id='$exam_id'");
$exam = mysqli_fetch_assoc($exam_query);
$attempts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM results WHERE exam_id='$exam_id'"))['c'];
$locked = ($attempts > 0);

/* ================= HANDLE ACTIONS ================= */

// ADD NEW QUESTION TO BUFFER
if (isset($_POST['add_new_question']) && !$locked) {
    $_SESSION['edit_buffer'][$exam_id][] = [
        'exam_question_id' => 'new_' . time(),
        'question' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct_option' => 'A'
    ];
    header("Location: manage_questions.php?exam_id=$exam_id&qno=" . count($_SESSION['edit_buffer'][$exam_id]));
    exit;
}

// DELETE FROM BUFFER
if (isset($_POST['delete_question']) && !$locked) {
    array_splice($_SESSION['edit_buffer'][$exam_id], $qno - 1, 1);
    $new_qno = max(1, $qno - 1);
    header("Location: manage_questions.php?exam_id=$exam_id&qno=$new_qno");
    exit;
}

// DISCARD ALL CHANGES
if (isset($_POST['discard_changes'])) {
    unset($_SESSION['edit_buffer'][$exam_id]);
    header("Location: exams.php");
    exit;
}

// SAVE TO BUFFER & NAVIGATION
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && !$locked) {
    $idx = $qno - 1;
    $_SESSION['edit_buffer'][$exam_id][$idx]['question'] = $_POST['question'];
    $_SESSION['edit_buffer'][$exam_id][$idx]['option_a'] = $_POST['a'];
    $_SESSION['edit_buffer'][$exam_id][$idx]['option_b'] = $_POST['b'];
    $_SESSION['edit_buffer'][$exam_id][$idx]['option_c'] = $_POST['c'];
    $_SESSION['edit_buffer'][$exam_id][$idx]['option_d'] = $_POST['d'];
    $_SESSION['edit_buffer'][$exam_id][$idx]['correct_option'] = $_POST['correct'];

    if ($_POST['action'] == 'next' && $qno < count($_SESSION['edit_buffer'][$exam_id])) $qno++;
    elseif ($_POST['action'] == 'prev' && $qno > 1) $qno--;
    
    // COMMIT BUFFER TO LIVE DATABASE
    if ($_POST['action'] == 'finish') {
        mysqli_begin_transaction($conn);
        try {
            mysqli_query($conn, "DELETE FROM exam_questions WHERE exam_id='$exam_id'");
            foreach ($_SESSION['edit_buffer'][$exam_id] as $q) {
                $qt = mysqli_real_escape_string($conn, $q['question']);
                $oa = mysqli_real_escape_string($conn, $q['option_a']);
                $ob = mysqli_real_escape_string($conn, $q['option_b']);
                $oc = mysqli_real_escape_string($conn, $q['option_c']);
                $od = mysqli_real_escape_string($conn, $q['option_d']);
                $co = mysqli_real_escape_string($conn, $q['correct_option']);
                mysqli_query($conn, "INSERT INTO exam_questions (exam_id, question, option_a, option_b, option_c, option_d, correct_option) VALUES ('$exam_id', '$qt', '$oa', '$ob', '$oc', '$od', '$co')");
            }
            mysqli_commit($conn);
            unset($_SESSION['edit_buffer'][$exam_id]);
            $_SESSION['toast_msg'] = "Academic records updated successfully.";
            $_SESSION['toast_type'] = "success";
            header("Location: exams.php");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            die("Critical Error: Database Transaction Failed.");
        }
    }
    header("Location: manage_questions.php?exam_id=$exam_id&qno=$qno");
    exit;
}

$buffer = $_SESSION['edit_buffer'][$exam_id];
$totalQ = count($buffer);
$question = $buffer[$qno - 1] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions | JSS Academic</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Merriweather:ital,wght@1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root { --primary: #1a3c6d; --accent: #c5a059; --bg: #f0f2f5; --sidebar-width: 260px; }
        body { font-family: 'Outfit', sans-serif; background: var(--bg); margin: 0; color: #1e293b; }

        /* --- UNIFIED NAVIGATION --- */
        .top-navbar {
            position: fixed; top: 0; right: 0; left: var(--sidebar-width);
            height: 70px; background: rgba(255,255,255,0.9); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.08); display: flex; align-items: center; justify-content: space-between;
            padding: 0 40px; z-index: 1000;
        }

        .main { padding: 110px 40px 40px 40px; margin-left: var(--sidebar-width); transition: 0.3s; }

        /* --- EDITOR LAYOUT --- */
        .editor-layout { display: grid; grid-template-columns: 1fr 320px; gap: 30px; align-items: start; }
        
        .question-card { 
            background: white; border-radius: 24px; padding: 40px; 
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.02);
        }

        .nav-panel { 
            background: white; border-radius: 20px; padding: 25px; 
            border: 1px solid rgba(0,0,0,0.03); position: sticky; top: 110px; 
        }

        .unsaved-badge {
            background: #fffbeb; color: #b45309; padding: 6px 14px; border-radius: 12px;
            font-size: 11px; font-weight: 800; border: 1px solid #fde68a; display: inline-flex; align-items: center; gap: 8px;
        }

        label { display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 10px; letter-spacing: 0.5px; }
        
        textarea, .custom-input, select { 
            width: 100%; padding: 14px 18px; border: 1px solid #e2e8f0; 
            border-radius: 14px; margin-bottom: 25px; font-family: inherit; font-size: 14px; background: #fcfcfd; box-sizing: border-box;
        }
        textarea { min-height: 140px; }

        /* --- NAVIGATION GRID --- */
        .q-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-top: 20px; }
        .q-link { 
            display: flex; align-items: center; justify-content: center; height: 42px; 
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; 
            text-decoration: none; color: #64748b; font-size: 13px; font-weight: 700; transition: 0.2s;
        }
        .q-link.active { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 4px 10px rgba(26, 60, 109, 0.2); }

        /* --- BUTTONS --- */
        .btn-base { padding: 14px 24px; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 10px; transition: 0.3s; }
        .btn-finish { background: var(--primary); color: white; }
        .btn-nav { background: #f1f5f9; color: var(--primary); }
        .btn-nav:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-delete { background: #fef2f2; color: #dc2626; font-size: 12px; }

        @media (max-width: 992px) {
            .top-navbar { left: 0; padding: 0 20px; }
            .main { margin-left: 0; padding: 100px 20px 20px 20px; }
            .editor-layout { grid-template-columns: 1fr; }
            .nav-panel { position: static; order: 2; }
            .question-card { order: 1; }
        }
    </style>
</head>
<body>

<header class="top-navbar">
    <div style="display: flex; align-items: center; gap: 15px;">
        <a href="exams.php" style="color: var(--primary); text-decoration: none;"><i class="fas fa-chevron-left"></i></a>
        <div style="font-size: 13px; color: #64748b; font-weight: 500;">
            Editor / <span style="color: var(--primary); font-weight: 700;">Question Moderation</span>
        </div>
    </div>
    <div style="display: flex; gap: 10px;">
        <span class="unsaved-badge"><i class="fas fa-history"></i> Draft Buffer Active</span>
    </div>
</header>

<div class="wrapper">
    <?php include '../includes/sidebar_admin.php'; ?>

    <div class="main">
        <div class="editor-layout">
            <div class="question-card">
                <?php if ($question): ?>
                    <form method="post" id="qForm">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                            <h3 style="margin:0; font-family: 'Merriweather'; color: var(--primary);">Question #<?= $qno ?></h3>
                            <?php if(!$locked): ?>
                            <button type="button" onclick="confirmDeleteQ()" class="btn-base btn-delete"><i class="fas fa-trash-alt"></i> Remove</button>
                            <?php endif; ?>
                        </div>

                        <label>Question Statement</label>
                        <textarea name="question" required><?= htmlspecialchars($question['question']) ?></textarea>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0 25px;">
                            <div>
                                <label>Option A</label>
                                <input type="text" name="a" class="custom-input" value="<?= htmlspecialchars($question['option_a']) ?>" required>
                                <label>Option B</label>
                                <input type="text" name="b" class="custom-input" value="<?= htmlspecialchars($question['option_b']) ?>" required>
                            </div>
                            <div>
                                <label>Option C</label>
                                <input type="text" name="c" class="custom-input" value="<?= htmlspecialchars($question['option_c']) ?>" required>
                                <label>Option D</label>
                                <input type="text" name="d" class="custom-input" value="<?= htmlspecialchars($question['option_d']) ?>" required>
                            </div>
                        </div>

                        <label>Correct Answer Key</label>
                        <select name="correct" required>
                            <?php foreach(['A','B','C','D'] as $opt): ?>
                                <option value="<?= $opt ?>" <?= $question['correct_option']==$opt?'selected':'' ?>>Final Option <?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>

                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 30px; margin-top: 10px;">
                            <div style="display: flex; gap: 12px;">
                                <button type="button" onclick="navTo('prev')" class="btn-base btn-nav" <?= $qno <= 1 ? 'disabled' : '' ?>><i class="fas fa-arrow-left"></i></button>
                                <button type="button" onclick="navTo('next')" class="btn-base btn-nav" <?= $qno >= $totalQ ? 'disabled' : '' ?>><i class="fas fa-arrow-right"></i></button>
                            </div>
                            
                            <button type="button" onclick="confirmFinish()" class="btn-base btn-finish">
                                <i class="fas fa-cloud-upload-alt"></i> Commit Changes
                            </button>
                            <input type="hidden" name="action" id="hiddenAction" value="save">
                        </div>
                    </form>
                <?php else: ?>
                    <div style="text-align: center; padding: 60px 0;">
                        <i class="fas fa-layer-group" style="font-size: 50px; color: #e2e8f0; margin-bottom: 20px;"></i>
                        <h4 style="color: #94a3b8;">Empty Question Pool</h4>
                        <p style="color: #cbd5e1; font-size: 14px;">Use the panel on the right to add your first question.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="nav-panel">
                <form method="post">
                    <button type="submit" name="add_new_question" class="btn-base btn-nav" style="width: 100%; justify-content: center; background: #f8fafc; border: 1px dashed #cbd5e0; margin-bottom: 25px;">
                        <i class="fas fa-plus-circle"></i> Add New Question
                    </button>
                </form>
                
                <label>Jump to Number</label>
                <div class="q-grid">
                    <?php for($i=1; $i<=$totalQ; $i++): ?>
                        <a href="manage_questions.php?exam_id=<?= $exam_id ?>&qno=<?= $i ?>" class="q-link <?= $i==$qno?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>

                <hr style="border: 0; border-top: 1px solid #f1f5f9; margin: 25px 0;">
                
                <form method="post" id="discardForm">
                    <input type="hidden" name="discard_changes" value="1">
                    <button type="button" onclick="confirmDiscard()" style="width: 100%; background: transparent; border: none; color: #94a3b8; font-size: 12px; font-weight: 700; cursor: pointer;">
                        <i class="fas fa-times-circle"></i> DISCARD DRAFT
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function navTo(direction) {
    document.getElementById('hiddenAction').value = direction;
    document.getElementById('qForm').submit();
}

function confirmFinish() {
    Swal.fire({
        title: 'Commit to Database?',
        text: "This will overwrite live questions with your current draft.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#1a3c6d',
        confirmButtonText: 'Yes, Save Live'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('hiddenAction').value = 'finish';
            document.getElementById('qForm').submit();
        }
    });
}

function confirmDiscard() {
    Swal.fire({
        title: 'Discard Draft?',
        text: "All unsaved changes in this session will be lost.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Discard'
    }).then((result) => {
        if (result.isConfirmed) { document.getElementById('discardForm').submit(); }
    });
}

function confirmDeleteQ() {
    Swal.fire({
        title: 'Delete Question?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Remove'
    }).then((result) => {
        if (result.isConfirmed) {
            const f = document.createElement('form');
            f.method='post';
            f.innerHTML = '<input type="hidden" name="delete_question" value="1">';
            document.body.appendChild(f);
            f.submit();
        }
    });
}
</script>

</body>
</html>