<?php
include 'db.php';
session_start();

if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_course'])) {
    $u_id = $_POST['t_id']; // This is actually the user ID
    $c_id = $_POST['c_id'];
    
    // Get the t_id from tbl_teachers
    $teacher_query = $conn->query("SELECT t_id FROM tbl_teachers WHERE t_user_id = $u_id");
    if ($teacher_query && $teacher_query->num_rows > 0) {
        $t_id = $teacher_query->fetch_assoc()['t_id'];
    } else {
        // If no entry in tbl_teachers, create one first
        $teacher_data = $conn->query("SELECT u_first_name, u_last_name FROM tbl_user WHERE u_id = $u_id");
        if ($teacher_data && $teacher_data->num_rows > 0) {
            $tdata = $teacher_data->fetch_assoc();
            $dept = "General";
            $stmt = $conn->prepare("INSERT INTO tbl_teachers (t_first_name, t_last_name, t_department, t_user_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $tdata['u_first_name'], $tdata['u_last_name'], $dept, $u_id);
            $stmt->execute();
            $t_id = $stmt->insert_id;
            $stmt->close();
        }
    }

    $check = $conn->query("SELECT * FROM tbl_teacher_courses WHERE t_id = $t_id AND c_id = $c_id");
    if ($check->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO tbl_teacher_courses (t_id, c_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $t_id, $c_id);
        $stmt->execute();
        $stmt->close();
        $msg = "Course assigned to teacher successfully!";
    } else {
        $msg = "This course is already assigned to this teacher.";
    }
}

// Fetch all teachers from tbl_user with their departments
$teachers = $conn->query("
    SELECT 
        u.u_id,
        COALESCE(t.t_id, 0) AS t_id,
        u.u_first_name AS t_first_name,
        u.u_last_name AS t_last_name,
        COALESCE(t.t_department, 'Not Set') AS t_department
    FROM tbl_user u
    LEFT JOIN tbl_teachers t ON u.u_id = t.t_user_id
    WHERE u.u_type = 'Teacher'
    ORDER BY u.u_first_name
");

// Get selected teacher ID from request
$selected_teacher_id = isset($_GET['t_id']) ? (int)$_GET['t_id'] : null;
$selected_teacher_t_id = null; // This will store the actual t_id from tbl_teachers
$assigned_courses = null;
$available_courses = null;

if ($selected_teacher_id) {
    // Get the t_id for this teacher (from tbl_teachers) or create mapping
    $teacher_check = $conn->query("SELECT t_id FROM tbl_teachers WHERE t_user_id = $selected_teacher_id");
    if ($teacher_check && $teacher_check->num_rows > 0) {
        $selected_teacher_t_id = $teacher_check->fetch_assoc()['t_id'];
    } else {
        // If no tbl_teachers entry, use the u_id as identifier
        $selected_teacher_t_id = $selected_teacher_id;
    }
    
    // Fetch courses already assigned to this teacher
    $assigned_courses = $conn->query("
        SELECT c.*, d.d_name, tc.tc_id FROM tbl_courses c
        JOIN tbl_teacher_courses tc ON c.c_id = tc.c_id
        JOIN tbl_departments d ON c.d_id = d.d_id
        WHERE tc.t_id = $selected_teacher_t_id
        ORDER BY d.d_name, c.c_name
    ");

    // Fetch courses NOT assigned to this teacher
    $available_courses = $conn->query("
        SELECT c.*, d.d_name FROM tbl_courses c
        LEFT JOIN tbl_teacher_courses tc ON (c.c_id = tc.c_id AND tc.t_id = $selected_teacher_t_id)
        JOIN tbl_departments d ON c.d_id = d.d_id
        WHERE tc.tc_id IS NULL
        ORDER BY d.d_name, c.c_name
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Courses to Teachers</title>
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
        .form-container h3 { margin-top: 0; }
        .form-container label { 
            color: white; 
            font-weight: bold; 
            display: block;
            margin-bottom: 8px;
            margin-top: 15px;
        }
        .form-container label:first-of-type { margin-top: 0; }
        .form-container select, .form-container input { 
            color: black; 
            background: white; 
            width: 100%;
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-size: 0.95rem;
        }
        .form-container select option { 
            color: black; 
            background: white; 
        }
        .table-container { flex: 2; min-width: 400px; }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background: rgba(0, 33, 71, 0.9);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td { 
            padding: 12px; 
            border: 1px solid #444; 
            text-align: left; 
            color: white; 
        }
        th { 
            background: #C5B358; 
            color: #002147;
            font-weight: bold;
        }
        tr:hover { background: rgba(197, 179, 88, 0.1); }
        
        .btn-assign { 
            width: 100%; 
            margin-top: 15px; 
            cursor: pointer;
            padding: 10px;
            background: #C5B358;
            color: #002147;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-assign:hover { 
            background: #dfc851;
            transform: translateY(-2px);
        }
        .message { 
            padding: 12px; 
            margin-bottom: 15px; 
            border-radius: 4px; 
            background: rgba(52, 147, 4, 0.2); 
            border: 1px solid #349304; 
            color: #349304;
            font-weight: 500;
        }
        .btn-remove { 
            padding: 6px 12px; 
            font-size: 0.85rem; 
            background: #c0392b; 
            color: white; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }
        .btn-remove:hover { 
            background: #a93226;
            transform: translateY(-1px);
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }
        .empty-state p { margin: 0; }
    </style>
</head>
<body>
    <div class="container" style="width: 95%; max-width: 1000px;">
        <h1>Assign Courses to Teachers</h1>
        <p>Select a teacher and assign courses to them.</p>

        <?php if (!empty($msg)): ?>
            <div class="message"><?php echo $msg; ?></div>
        <?php endif; ?>

        <div class="layout-flex">
            <!-- Left Side: Teacher & Course Selection -->
            <div style="flex: 1; min-width: 300px;">
                <div class="form-container">
                    <h3 style="color: #C5B358; margin-top: 0;">1. Select Teacher</h3>
                    <form method="GET">
                        <label>Teacher:</label>
                        <select name="t_id" onchange="this.form.submit();">
                            <option value="">-- Choose Teacher --</option>
                            <?php while($t = $teachers->fetch_assoc()): ?>
                                <option value="<?= $t['u_id']; ?>" <?= ($selected_teacher_id == $t['u_id']) ? 'selected' : ''; ?>>
                                    <?= $t['t_first_name'] . " " . $t['t_last_name'] . " (" . $t['t_department'] . ")"; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>

                <?php if ($selected_teacher_id): ?>
                <div class="form-container" style="margin-top: 20px;">
                    <h3 style="color: #C5B358; margin-top: 0;">2. Assign New Course</h3>
                    <form method="POST">
                        <input type="hidden" name="t_id" value="<?= $selected_teacher_id; ?>">
                        <label>Available Courses:</label>
                        <select name="c_id" required>
                            <option value="">-- Select Course --</option>
                            <?php 
                            if ($available_courses && $available_courses->num_rows > 0):
                                while($c = $available_courses->fetch_assoc()): ?>
                                    <option value="<?= $c['c_id']; ?>"><?= $c['c_name'] . " (" . $c['d_name'] . ")"; ?></option>
                                <?php endwhile;
                            else: ?>
                                <option value="">No courses available</option>
                            <?php endif; ?>
                        </select>
                        <button type="submit" name="assign_course" class="btn-assign">Assign Course</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="form-container" style="margin-top: 20px; border-style: dashed;">
                    <div class="empty-state">
                        <p>👉 Select a teacher to assign courses</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Side: Assigned Courses Table -->
            <div class="table-container" style="flex: 1.5; min-width: 400px;">
                <?php if ($selected_teacher_id && $assigned_courses && $assigned_courses->num_rows > 0): ?>
                <h3 style="text-align: left; color: #C5B358; margin-bottom: 15px;">Assigned Courses (<?php echo $assigned_courses->num_rows; ?>)</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th style="width: 90px; text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($ac = $assigned_courses->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $ac['c_code']; ?></td>
                            <td><?php echo $ac['c_name']; ?></td>
                            <td><?php echo $ac['d_name']; ?></td>
                            <td style="text-align: center;">
                                <a href="remove_teacher_course.php?tc_id=<?php echo $ac['tc_id']; ?>&t_id=<?php echo $selected_teacher_id; ?>" 
                                   class="btn-remove" onclick="return confirm('Remove this course?')">Remove</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php elseif ($selected_teacher_id): ?>
                <div class="form-container" style="border-style: dashed;">
                    <div class="empty-state">
                        <p>No courses assigned to this teacher yet.</p>
                    </div>
                </div>
                <?php else: ?>
                <div class="form-container" style="border-style: dashed;">
                    <div class="empty-state">
                        <p>Select a teacher to view their courses</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-actions" style="margin-top: 20px;">
            <a href="admin_dash.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
