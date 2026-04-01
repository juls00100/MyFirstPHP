<?php
include 'db.php';
session_start();
if (!isset($_SESSION)) { session_start(); }

$msg = "";
// determine whether current user is an administrator
$isAdmin = (isset($_SESSION['u_type']) && $_SESSION['u_type'] === 'Admin');

// fetch department list (used for admin when creating teacher or student, and also for student if desired)
$departments = [];
$hasDeptColumn = false;
$hasYearColumn = false;
$colCheck = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_department'");
if ($colCheck && $colCheck->num_rows > 0) {
    $hasDeptColumn = true;
    $res = $conn->query("SELECT d_name FROM tbl_departments ORDER BY d_name");
    while ($row = $res->fetch_assoc()) {
        $departments[] = $row['d_name'];
    }
}
$colCheckY = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_year'");
if ($colCheckY && $colCheckY->num_rows > 0) {
    $hasYearColumn = true;
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fname = $_POST['u_first_name'];
    $lname = $_POST['u_last_name'];
    $email = $_POST['u_email'];
    $rawPwd = $_POST['u_password'];

    // server-side validation for password
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $rawPwd)) {
        $msg = "❌ Password must be at least 8 characters and include letters and numbers.";
    }

    // determine type early so we know which fields are required
    if (empty($msg)) {
        if ($isAdmin) {
            $type   = isset($_POST['u_type']) ? $_POST['u_type'] : 'Student'; 
            $status = 'Approved';
        } else {
            $type   = 'Student'; 
            $status = 'Pending';
        }
    }

    // require department/year for students (and dept for teachers when admin)
    if (empty($msg) && ($hasDeptColumn || $hasYearColumn)) {
        if ($hasDeptColumn) {
            $dept = isset($_POST['u_department']) ? trim($_POST['u_department']) : '';
            if ($type === 'Student' && $dept === '') {
                $msg = "❌ Please select a department.";
            }
        }
        if ($hasYearColumn) {
            $year = isset($_POST['u_year']) ? trim($_POST['u_year']) : '';
            if ($type === 'Student' && $year === '') {
                $msg = "❌ Please enter your year.";
            }
        }
    }

    if (empty($msg)) {
        $pass = password_hash($rawPwd, PASSWORD_DEFAULT);
    }

    if (empty($msg)) {
        // Check if email exists
        $check = $conn->prepare("SELECT u_id FROM tbl_user WHERE u_email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = "❌ This email is already registered.";
        } else {
            $schoolID = isset($_POST['u_schoolID']) ? $_POST['u_schoolID'] : '';
            if ($hasDeptColumn || $hasYearColumn) {
                // already sanitized above, but ensure variables exist
                if (!$hasDeptColumn) { $dept = ''; }
                if (!$hasYearColumn) { $year = ''; }
                // build column list dynamically
                $cols = "u_first_name, u_last_name, u_email, u_password, u_type, u_status, u_schoolID";
                $placeholders = "?,?,?,?,?,?,?";
                $types = "sssssss";
                $params = [&$fname, &$lname, &$email, &$pass, &$type, &$status, &$schoolID];
                if ($hasDeptColumn) {
                    $cols .= ", u_department";
                    $placeholders .= ",?";
                    $types .= "s";
                    $params[] = &$dept;
                }
                if ($hasYearColumn) {
                    $cols .= ", u_year";
                    $placeholders .= ",?";
                    $types .= "s";
                    $params[] = &$year;
                }
                $sql = "INSERT INTO tbl_user ($cols) VALUES ($placeholders)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
            } else {
                $stmt = $conn->prepare("INSERT INTO tbl_user (u_first_name, u_last_name, u_email, u_password, u_type, u_status, u_schoolID) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $fname, $lname, $email, $pass, $type, $status, $schoolID);
            }
            if ($stmt->execute()) {
                $newUserId = $stmt->insert_id;
                if ($isAdmin && $type === 'Teacher') {
                    $dept = $_POST['u_department'];
                    $stmt2 = $conn->prepare("INSERT INTO tbl_teachers (t_first_name, t_last_name, t_department, t_user_id) VALUES (?, ?, ?, ?)");
                    $stmt2->bind_param("sssi", $fname, $lname, $dept, $newUserId);
                    $stmt2->execute();
                    $stmt2->close();
                }
                // Always redirect to login page after registration if normal user
                if (!$isAdmin) {
                    header("Location: login.php?registered=true");
                } else {
                    $_SESSION['flash'] = "User account created successfully (Email: $email).";
                    $_SESSION['flash_type'] = 'success';
                    header('Location: register.php');
                }
                exit();
            } else {
                $msg = "❌ Registration failed. System error.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main Menu</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container registration-wide">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="message <?php echo $_SESSION['flash_type']; ?>">
            <?php echo $_SESSION['flash']; unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
        </div>
    <?php endif; ?>
    <header style="margin-bottom: 30px;">
        <h1>Create Your Account</h1>
        <p style="color: #C5B358;">Join the Academic Evaluation System</p>
    </header>

    <form method="POST" action="register.php" class="reg-form" id="registerForm">
        <div class="form-row">
            <div class="input-group">
                <label>First Name</label>
                <input type="text" name="u_first_name" placeholder="Julios" required>
            </div>
            <div class="input-group">
                <label>Last Name</label>
                <input type="text" name="u_last_name" placeholder="Camps" required>
            </div>
        </div>

        <div class="form-row">
            <div class="input-group">
                <label>Email Address</label>
                <input type="email" name="u_email" placeholder="jejemon@example.com" required>
            </div>
            <div class="input-group" id="student-fields" <?php if ($isAdmin && isset($_POST['u_type']) && $_POST['u_type']==='Teacher') echo 'style="display:none;"'; ?>>
                <label>School ID</label>
                <input type="text" name="u_schoolID" placeholder="OU-88-12345" required>
            </div>
        </div>

        <?php if ($isAdmin): ?>
        <div class="form-row">
            <div class="input-group">
                <label>User Type</label>
                <select name="u_type" id="u_type">
                    <option value="Student">Student</option>
                    <option value="Teacher">Teacher</option>
                </select>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($hasDeptColumn || $hasYearColumn): ?>
        <div class="form-row">
            <?php if ($hasDeptColumn): ?>
            <div class="input-group" id="dept-row">
                <label>Department</label>
                <select name="u_department" id="u_department" required>
                    <?php foreach($departments as $d): ?>
                        <option value="<?php echo htmlspecialchars($d); ?>" style="color: black;"><?php echo htmlspecialchars($d); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if ($hasYearColumn): ?>
            <div class="input-group" id="year-row">
                <label>Year</label>
                <input type="text" name="u_year" placeholder="e.g. 1st Year" required>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="form-row">
            <div class="input-group" style="position: relative;">
                <label>Password</label>
                <input type="password" id="u_password" name="u_password" required>
                <span id="togglePassword" style="position: absolute; right: 15px; top: 45px; cursor: pointer; '🕶️' : '👓'"></span>
            </div>
        </div>

        <div class="button-container">
            <button type="submit" class="btn-a">Complete Registration</button>
        </div>
        <?php if (isset($msg)) { echo "<p class='message error'>" . $msg . "</p>"; } ?>
    </form>
    <div class="footer-actions">   
            <a href="login.php" class="back-btn">← Back to Menu</a>
        </div>
</div>

<script>
const togglePassword = document.querySelector('#togglePassword');
const password = document.querySelector('#u_password');

togglePassword.addEventListener('click', function (e) {
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);
    
    this.textContent = type === 'password' ? '🕶️' : '👓';
});

// show/hide fields based on type if admin
<?php if ($isAdmin): ?>
document.getElementById('u_type').addEventListener('change', function() {
    const studentFields = document.getElementById('student-fields');
    const yearRow = document.getElementById('year-row');
    // if there were teacher-specific fields we'd handle them here
    if (this.value === 'Teacher') {
        studentFields.style.display = 'none';
        if (yearRow) {
            yearRow.style.display = 'none';
            yearRow.querySelector('input')?.removeAttribute('required');
        }
    } else {
        studentFields.style.display = 'flex';
        if (yearRow) {
            yearRow.style.display = 'flex';
            yearRow.querySelector('input')?.setAttribute('required', '');
        }
    }
});
<?php endif; ?>

// shared alert/confirm functions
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

// validate password before submitting
const regForm = document.getElementById('registerForm');
if (regForm) {
    regForm.addEventListener('submit', function(e) {
        const pwd = document.getElementById('u_password').value;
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
     