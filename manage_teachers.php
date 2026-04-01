<?php
include 'db.php';
session_start();

// Security: Only Admin can manage teachers
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

// fetch departments for dropdowns
$departments = $conn->query("SELECT * FROM tbl_departments ORDER BY d_name");
$hasDepartments = ($departments->num_rows > 0);

// Handle Form Submission (Add Teacher)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_teacher'])) {
    if (!$hasDepartments) {
        $_SESSION['flash'] = "Please add a department before creating a teacher.";
        $_SESSION['flash_type'] = 'error';
        header('Location: manage_teachers.php');
        exit;
    } else {
        $fname = $_POST['t_first_name'];
        $lname = $_POST['t_last_name'];
        $dept  = $_POST['t_department'];
        $email = $_POST['t_email'];
        $rawPwd = $_POST['t_password'];
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $rawPwd)) {
            $_SESSION['flash'] = "Password must be at least 8 characters and include letters and numbers.";
            $_SESSION['flash_type'] = 'error';
            header('Location: manage_teachers.php');
            exit;
        }
        $password = password_hash($rawPwd, PASSWORD_DEFAULT);
        
        // Check if email already exists
        $check = $conn->query("SELECT * FROM tbl_user WHERE u_email = '$email'");
        if ($check->num_rows > 0) {
            $_SESSION['flash'] = "Email already exists!";
            $_SESSION['flash_type'] = 'error';
            header('Location: manage_teachers.php');
            exit;
        }
        
        // Create user account first
        $stmt = $conn->prepare("INSERT INTO tbl_user (u_first_name, u_last_name, u_email, u_password, u_type, u_status) VALUES (?, ?, ?, ?, ?, ?)");
        $u_type = 'Teacher';
        $u_status = 'Approved'; 
        $stmt->bind_param("ssssss", $fname, $lname, $email, $password, $u_type, $u_status);
        $stmt->execute();
        $user_id = $stmt->insert_id;
        $stmt->close();
        
        $stmt = $conn->prepare("INSERT INTO tbl_teachers (t_first_name, t_last_name, t_department, t_user_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $fname, $lname, $dept, $user_id);
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['flash'] = "Teacher account created successfully! Email: $email";
        $_SESSION['flash_type'] = 'success';
        header('Location: manage_teachers.php');
        exit;
    }
}

// Modified query: Get all teachers from tbl_user with linked data from tbl_teachers if available
$teachers = $conn->query("
    SELECT 
        COALESCE(t.t_id, 0) AS t_id,
        u.u_id,
        u.u_first_name AS t_first_name,
        u.u_last_name AS t_last_name,
        COALESCE(t.t_department, 'Not Set') AS t_department,
        u.u_email
    FROM tbl_user u
    LEFT JOIN tbl_teachers t ON u.u_id = t.t_user_id
    WHERE u.u_type = 'Teacher'
    ORDER BY u.u_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Teachers</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .layout-flex {
            display: flex;
            gap: 30px;
            align-items: flex-start;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        .form-container { 
            flex: 1; 
            min-width: 300px; 
            background: rgba(255, 255, 255, 0.05); 
            padding: 25px; 
            border-radius: 10px; 
            border: 1px solid #C5B358;
            text-align: left;
        }
        .form-container label { color: black; font-weight: bold; }
        .form-container input { color: black; background: white; }
        .table-container { flex: 2; min-width: 450px; }
        
        table { width: 100%; border-collapse: collapse; background: rgba(0, 33, 71, 0.9); }
        th, td { padding: 12px; border: 1px solid #444; text-align: left; color: white; }
        th { background: #C5B358; color: #002147; }
        
        .btn-add { width: 100%; margin-top: 15px; cursor: pointer; }
        .action-btns { display: flex; gap: 6px; justify-content: center; }
        .btn-small { padding: 5px 10px; font-size: 0.85rem; border-radius: 4px; text-decoration: none; display: inline-block; text-align: center; }
        .btn-edit { background: #3498db; color: white; }
        .btn-delete { background: #c0392b; color: white; }
        .message { padding: 12px; margin-bottom: 15px; border-radius: 4px; }
        .message.success { background: rgba(52, 147, 4, 0.2); border: 1px solid #349304; color: #349304; }
    </style>
</head>
<body>
    <div class="container" style="width: 95%; max-width: 1200px;">
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="message <?php echo $_SESSION['flash_type']; ?>">
                <?php echo $_SESSION['flash']; unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
            </div>
        <?php endif; ?>
        <h1>Manage Teachers</h1>
        <p>Register new teachers into the evaluation system. </p>

        <?php if (isset($_GET['msg'])): ?>
            <div class="message success" style="margin-bottom: 20px;">
                <?php 
                if ($_GET['msg'] === 'updated') echo "Teacher updated successfully!";
                elseif ($_GET['msg'] === 'deleted') echo "Teacher deleted successfully!";
                ?>
            </div>
        <?php endif; ?>

        <div class="layout-flex">
            <div class="form-container">
                <h3 style="color: #C5B358;">Add New Teacher</h3>
                <?php if (!$hasDepartments): ?>
                    <p style="color: #fff;">You must <a href="manage_departments.php" style="color: #C5B358; text-decoration:underline;">add a department</a> before registering teachers.</p>
                <?php else: ?>
                <form method="POST">
                    <label style="color: white;">First Name:</label>
                    <input type="text" name="t_first_name" required style="width:100%; padding: 8px; margin-bottom: 10px;">
                    
                    <label style="color: white;">Last Name:</label>
                    <input type="text" name="t_last_name" required style="width:100%; padding: 8px; margin-bottom: 10px;">
                    
                    <label style="color: white !important;">Department:</label>
                        <select name="t_department" required 
                            style="width:100%; 
                                padding: 8px; 
                                margin-bottom: 10px; 
                                color: white !important; 
                                background-color: #333 !important; 
                                border: 1px solid #C5B358;">
                            
                            <?php
                            $departments->data_seek(0);
                            while($drow = $departments->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($drow['d_name']); ?>" style="background: #222; color: white;">
                                    <?php echo htmlspecialchars($drow['d_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    
                    <label style="color: white;">Email (for login):</label>
                    <input type="email" name="t_email" required style="width:100%; padding: 8px; margin-bottom: 10px;">
                    
                    <label style="color: white;">Password (for login):</label>
                    <input type="password" name="t_password" required style="width:100%; padding: 8px; margin-bottom: 10px;">
                    
                    <button type="submit" name="add_teacher" class="btn-a btn-add">Create Teacher & Account</button>
                </form>
                <?php endif; ?>
            </div>

            <div class="table-container">
                <h3 style="text-align: left;">Registered Teachers (<?php echo $teachers->num_rows; ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Department</th>
                            <th style="width: 150px; text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($teachers->num_rows > 0): ?>
                            <?php while($row = $teachers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['u_id']; ?></td>
                                <td><?php echo $row['t_first_name'] . " " . $row['t_last_name']; ?></td>
                                <td><?php echo $row['t_department']; ?></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="edit_teacher.php?id=<?php echo $row['u_id']; ?>" class="btn-small btn-edit">Edit</a>
                                        <a href="delete_teacher.php?id=<?php echo $row['u_id']; ?>" class="btn-small btn-delete" onclick="return confirm('Delete this teacher?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;">No teachers found in the records.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
               
            </div>
        </div>
        <div class="footer-actions">
            <a href="admin_dash.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

<!-- shared scripts for alerts/modal and validation -->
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

// validate teacher password
const teacherForm = document.querySelector('form');
if (teacherForm) {
    teacherForm.addEventListener('submit', function(e) {
        const pwd = this.querySelector('input[name="t_password"]').value;
        const regex = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/;
        if (!regex.test(pwd)) {
            e.preventDefault();
            showCustomAlert('Password must be at least 8 characters and include letters and numbers.', 'error');
        }
    });
}
</script>
</body>
</html>