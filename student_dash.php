<?php
include 'db.php';
session_start();

// Security: Ensure user is logged in and is a Student
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Student') {
    header('Location: login.php');
    exit;
}

$u_id = $_SESSION['u_id'];

// determine whether we have department info on users
$hasDept = false;
$colChk = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_department'");
if ($colChk && $colChk->num_rows > 0) {
    $hasDept = true;
}

// count teachers in system (for progress display)
// count total teachers (used for metrics when no explicit assignments)
$teacher_query = $conn->query("SELECT COUNT(*) as count FROM tbl_teachers");
$total_teachers = $teacher_query ? $teacher_query->fetch_assoc()['count'] : 0;

// fetch this student's department if available
$userDept = '';
if ($hasDept) {
    $udq = $conn->query("SELECT u_department FROM tbl_user WHERE u_id = '$u_id'");
    if ($udq && $udq->num_rows > 0) {
        $userDept = $udq->fetch_assoc()['u_department'];
    }
}

// total evaluations done by this student
$evals_done_query = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations WHERE u_id = '$u_id' AND e_status = 'submitted'");
$evals_done = $evals_done_query ? $evals_done_query->fetch_assoc()['count'] : 0;

// fetch pending assignments for this student
$pending_evals = $conn->query(
    "SELECT e.e_id, t.* FROM tbl_evaluations e " .
    "JOIN tbl_teachers t ON e.t_id = t.t_id " .
    "WHERE e.u_id = '$u_id' AND e.e_status = 'Pending'"
);

$has_pending = ($pending_evals && $pending_evals->num_rows > 0);

// determine if the student has ever been assigned anything
$has_any_assignment = false;
$res_any = $conn->query("SELECT 1 FROM tbl_evaluations WHERE u_id = '$u_id' LIMIT 1");
if ($res_any && $res_any->num_rows > 0) {
    $has_any_assignment = true;
}

// flags for later display logic
$display_pending = $has_pending;
$no_assignments_yet = !$has_any_assignment;
$all_done = $has_any_assignment && !$has_pending;

if ($no_assignments_yet) {
    // until admin assigns teachers, don't show misleading totals
    $total_teachers = 0;
}

// if we have explicit pending assignments, update totals accordingly
if ($has_pending) {
    $assigned_count = $pending_evals->num_rows;
    $total_teachers = $assigned_count + $evals_done;
    $remaining = $assigned_count;
} else {
    // no pending items; metrics adjusted above
    $remaining = 0;
    if ($all_done) {
        $total_teachers = $evals_done; // any that were assigned already
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 10px;
            border-left: 5px solid #C5B358;
            text-align: left;
        }
        .stat-card h3 { color: #C5B358; margin: 0; }
        .stat-card p { font-size: 0.9em; margin: 5px 0; color: white; }
        
        .user-table { width: 100%; border-collapse: collapse; background: #002147; }
        .user-table th, .user-table td { padding: 12px; border: 1px solid #444; text-align: left; }
        .user-table th { background: #C5B358; color: #002147; }
        
        .dashboard-container {
            max-width: 1100px !important; 
            width: 90%;
        }
    </style>
</head>
<body>
    <div class="container dashboard-container">
        <h1>Student Dashboard</h1>
        <h2 style="text-align:left;">Evaluation Progress</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Teachers</h3>
                <p><?php echo $total_teachers; ?> Registered</p>
            </div>
            <div class="stat-card">
                <h3>Completed</h3>
                <p><?php echo $evals_done; ?> Evaluations</p>
            </div>
            <div class="stat-card">
                <h3>Remaining</h3>
                <p><?php echo isset($remaining) ? $remaining : ($total_teachers - $evals_done); ?> To-Do</p>
            </div>
        </div>

        <h2 style="text-align:left;">Available Teachers</h2>
        <table class="user-table"> <thead>
                <tr>
                    <th>Teacher Name</th>
                    <th>Department</th>
                    <th>Course</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($display_pending): ?>
                    <?php while($row = $pending_evals->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['t_first_name'] . " " . $row['t_last_name']; ?></td>
                        <td><?php echo $row['t_department']; ?></td>
                    <td><?php
                        if (isset($row['e_id']) && isset($row['c_id']) && $row['c_id']) {
                            $cinfo = $conn->query("SELECT c_name FROM tbl_courses WHERE c_id=".(int)$row['c_id'])->fetch_assoc();
                            echo $cinfo ? htmlspecialchars($cinfo['c_name']) : '-';
                        } else {
                            echo '-';
                        }
                    ?></td>
                         <td>
                            <!-- use evaluation id if available -->
                            <?php if (isset($row['e_id'])): ?>
                                <a href="evaluate.php?e_id=<?php echo $row['e_id']; ?>" class="btn-a" style="padding: 5px 10px; font-size: 0.8em;">Evaluate</a>
                            <?php else: ?>
                                <a href="evaluate.php?t_id=<?php echo $row['t_id']; ?>" class="btn-a" style="padding: 5px 10px; font-size: 0.8em;">Evaluate</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <?php if ($no_assignments_yet): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;">
                                You have not been assigned any teachers yet. Please wait for an administrator.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center;">
                                Excellent! You have evaluated all available teachers.
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 style="text-align:left;">Completed Evaluations</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>Teacher Name</th>
                    <th>Department</th>
                    <th>Date Evaluated</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $completed_evals = $conn->query("
                    SELECT t.t_first_name, t.t_last_name, t.t_department, e.date_added
                    FROM tbl_evaluations e
                    JOIN tbl_teachers t ON e.t_id = t.t_id
                    WHERE e.u_id = $u_id
                    ORDER BY e.date_added DESC
                ");
                if ($completed_evals && $completed_evals->num_rows > 0): ?>
                    <?php while($row = $completed_evals->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['t_first_name'] . " " . $row['t_last_name']; ?></td>
                        <td><?php echo $row['t_department']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['date_added'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" style="text-align:center;">
                            No evaluations completed yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer-actions" style="display: flex; gap: 10px; justify-content: center;">   
            <a href="edit_profile.php" class="back-btn" style="background: #C5B358; color: #002147;">Edit Profile</a>
            <a href="#" class="back-btn" onclick="showConfirm('Are you sure you want to logout?', function(res){ if(res) window.location='logout.php'; }); return false;">← Logout</a>
        </div>
    </div>

<!-- include shared confirm function -->
<script>
function showConfirm(message, callback) {
    let modal = document.getElementById('confirmModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.className = 'confirm-modal';
        modal.id = 'confirmModal';
        modal.innerHTML = `<div class="confirm-box"><p id="confirmMsg"></p>
            <button class="confirm-btn confirm">Yes</button>
            <button class="confirm-btn cancel">No</button></div>`;
        document.body.appendChild(modal);
        modal.querySelector('.confirm-btn.confirm').addEventListener('click', () => {
            modal.style.display = 'none';
            callback(true);
        });
        modal.querySelector('.confirm-btn.cancel').addEventListener('click', () => {
            modal.style.display = 'none';
            callback(false);
        });
    }
    modal.querySelector('#confirmMsg').textContent = message;
    modal.style.display = 'flex';
}
</script>
</body>
</html>