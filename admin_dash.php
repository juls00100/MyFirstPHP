<?php
include 'db.php';
session_start();


if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

// Handle Add Student Form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_student'])) {
    $fname = $_POST['u_first_name'];
    $lname = $_POST['u_last_name'];
    $email = $_POST['u_email'];

    // server-side password complexity check
    $rawPwd = $_POST['u_password'];
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $rawPwd)) {
        $_SESSION['flash'] = "Password must be at least 8 characters and include letters and numbers.";
        $_SESSION['flash_type'] = 'error';
        header('Location: admin_dash.php');
        exit;
    }
    $password = password_hash($rawPwd, PASSWORD_DEFAULT);
    
    // Check if email already exists
    $check = $conn->query("SELECT * FROM tbl_user WHERE u_email = '$email'");
    if ($check->num_rows > 0) {
        $_SESSION['flash'] = "Email already exists!";
        $_SESSION['flash_type'] = 'error';
        header('Location: admin_dash.php');
        exit;
    }
    
    // Create student account
    $stmt = $conn->prepare("INSERT INTO tbl_user (u_first_name, u_last_name, u_email, u_password, u_type, u_status) VALUES (?, ?, ?, ?, ?, ?)");
    $u_type = 'Student';
    $u_status = 'Active';
    $stmt->bind_param("ssssss", $fname, $lname, $email, $password, $u_type, $u_status);
    $stmt->execute();
    $stmt->close();
    
    $_SESSION['flash'] = "Student account created successfully! Email: $email";
    $_SESSION['flash_type'] = 'success';
    header('Location: admin_dash.php');
    exit;
}

// Get accurate counts from the database
$teacher_query = $conn->query("SELECT COUNT(*) as count FROM tbl_user WHERE u_type = 'Teacher'");
$teacher_count = $teacher_query->fetch_assoc()['count'];

$course_query = $conn->query("SELECT COUNT(*) as count FROM tbl_courses");
$course_count = $course_query->fetch_assoc()['count'];

$questions_query = $conn->query("SELECT COUNT(*) as count FROM tbl_questions");
$questions_count = $questions_query->fetch_assoc()['count'];

$students_count_query = $conn->query("SELECT COUNT(*) as count FROM tbl_user WHERE u_type = 'Student'");
$students_count = $students_count_query->fetch_assoc()['count'];

$evaluations_query = $conn->query("SELECT COUNT(*) as count FROM tbl_evaluations");
$evaluations_count = $evaluations_query->fetch_assoc()['count'];

$pending_users_list = $conn->query("SELECT * FROM tbl_user WHERE u_status = 'Pending' ORDER BY u_type ASC");


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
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
        .stat-card p { font-size: 0.9em; margin: 5px 0; }
        
        .user-table { width: 100%; border-collapse: collapse; background: #002147; }
        .user-table th, .user-table td { padding: 12px; border: 1px solid #444; text-align: left; }
        .user-table th { background: #C5B358; color: #002147; }
    </style>
</head>
<body>
    <div class="container" style="width: 100%; max-width: 1100px;">
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="message <?php echo $_SESSION['flash_type']; ?>">
                <?php echo $_SESSION['flash']; unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
            </div>
        <?php endif; ?>
        <h1>Admin Dashboard</h1>
        <h2 style="text-align:left;">System Overview</h2>
        <div class="stats-grid">
            <a href="manage_teachers.php" class="stat-link">
            <div class="stat-card">
                <h3>Teachers</h3>
                <p><?php echo $teacher_count; ?> Registered</p>
            </div>
            </a>
            <a href="manage_courses.php" class="stat-link">
            <div class="stat-card">
                <h3>Courses</h3>
                <p><?php echo $course_count; ?> Courses</p>
            </div>
            </a>
            <a href="manage_departments.php" class="stat-link">
            <div class="stat-card">
                <h3>Departments</h3>
                <p>Organize Courses</p>
            </div>
            </a>
            <a href="assign_teacher_courses.php" class="stat-link">
            <div class="stat-card">
                <h3>Assign Courses</h3>
                <p>Manage Teacher Courses</p>
            </div>
            </a>
            <a href="questions.php" class="stat-link">
            <div class="stat-card">
                <h3>Questions</h3>
                <p><?php echo $questions_count; ?> Questions</p>
            </div>
            </a>
            <a href="assign_evaluations.php" class="stat-link">
            <div class="stat-card">
                <h3>Assign Evaluations</h3>
                <p>Pick teachers & students</p>
            </div>
            </a>
            <a href="manage_students.php" class="stat-link">
            <div class="stat-card">
                <h3>Students</h3>
                <p><?php echo $students_count; ?> Total Student/s</p>
            </div>
            </a>
            <a href="view_evaluations_admin.php" class="stat-link">
            <div class="stat-card">
                <h3>Evaluations</h3>
                <p><?php echo $evaluations_count; ?> Completed</p>
            </div>
            </a>
        </div>
        
        

        <h2 style="text-align:left;">Pending Account Approvals</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th style="width: 100px; text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($pending_users_list->num_rows > 0): 
                    $current_group = ""; // Variable to track the role group
                    
                    while($row = $pending_users_list->fetch_assoc()): 
                        // Check if we have moved to a new category (e.g., from Admin to Student)
                        if ($current_group != $row['u_type']): 
                            $current_group = $row['u_type'];
                ?>
                            <tr style="background: rgba(197, 179, 88, 0.2);">
                                <td colspan="5" style="font-weight: bold; color: #C5B358; text-transform: uppercase; letter-spacing: 1px;">
                                    Pending <?php echo $current_group; ?>s
                                </td>
                            </tr>
                <?php 
                        endif; 
                ?>
                    <tr>
                        <td><a class="btn-z"> <?php echo $row['u_first_name'] . " " . $row['u_last_name']; ?></a></td>
                        <td><?php echo $row['u_email']; ?></td>
                        <td><?php echo $row['u_type']; ?></td>
                        <td><span style="color:orange;"><?php echo $row['u_status']; ?></span></td>
                        <td>
                            <div class="action-btns">
                                <a href="approve.php?id=<?php echo $row['u_id']; ?>" class="btn-a btn-small">Approve</a>
                                <a href="reject.php?id=<?php echo $row['u_id']; ?>" class="btn-a btn-small btn-reject" onclick="return confirm('Sure ka ga?')">Reject</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">All registered users have been approved.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer-actions">   
    <a href="#" class="back-btn" onclick="showConfirm('Are you sure you want to logout?', function(res){ if(res) window.location='logout.php'; }); return false;">← Logout</a>
</div>
    </div>

<!-- shared modal/alert scripts -->
<script>
function showCustomAlert(message, type='success', duration=3000) {
    const box = document.createElement('div');
    box.className = 'custom-alert ' + type;
    box.textContent = message;
    document.body.appendChild(box);
    box.style.display = 'block';
    setTimeout(() => { box.style.opacity = 0; setTimeout(() => box.remove(), 500); }, duration);
}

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

// password validation when adding student
const adminForm = document.querySelector('form[method="POST"]');
if (adminForm) {
    adminForm.addEventListener('submit', function(e) {
        const pwd = this.querySelector('input[name="u_password"]').value;
        const regex = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/; // min8, letter and number
        if (!regex.test(pwd)) {
            e.preventDefault();
            showCustomAlert('Password must be at least 8 characters and include letters and numbers.', 'error');
        }
    });
}
</script>
</body>
</html>