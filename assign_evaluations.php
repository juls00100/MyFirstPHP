<?php
include 'db.php';
session_start();

// only admin
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

$msg = '';

$hasDeptColumn = false;
$hasYearColumn = false;
$col = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_department'");
if ($col && $col->num_rows > 0) { $hasDeptColumn = true; }
$col2 = $conn->query("SHOW COLUMNS FROM tbl_user LIKE 'u_year'");
if ($col2 && $col2->num_rows > 0) { $hasYearColumn = true; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_eval'])) {
    $teacher_id = (int)$_POST['teacher'];
    $course_id  = (int)$_POST['course'];
    $selected_students = isset($_POST['students']) ? $_POST['students'] : [];
    foreach ($selected_students as $stu) {
        $stu = (int) $stu;
        $check = $conn->query("SELECT * FROM tbl_evaluations WHERE u_id = $stu AND t_id = $teacher_id AND e_status IN ('Pending','submitted')");
        if ($check && $check->num_rows > 0) continue;

        $stmt = $conn->prepare("INSERT INTO tbl_evaluations (u_id, t_id, c_id, e_status) VALUES (?, ?, ?, 'Pending')");
        $stmt->bind_param("iii", $stu, $teacher_id, $course_id);
        $stmt->execute();
        $stmt->close();
    }
    $msg = "Assignments completed.";
}

// fetch teachers list
$teachers = $conn->query("SELECT u.u_id, COALESCE(t.t_id,u.u_id) as t_id, u.u_first_name, u.u_last_name FROM tbl_user u LEFT JOIN tbl_teachers t ON u.u_id = t.t_user_id WHERE u.u_type='Teacher' ORDER BY u.u_first_name");

// fetch departments for optional filtering later
$departments = $conn->query("SELECT * FROM tbl_departments ORDER BY d_name");

// load all courses (used for default listing and mapping)
$all_courses = $conn->query("SELECT c.*, d.d_name FROM tbl_courses c LEFT JOIN tbl_departments d ON c.d_id=d.d_id ORDER BY d.d_name, c.c_name");

// build teacher->courses mapping for client-side filtering
$teacher_courses_map = [];
$tc_res = $conn->query("SELECT tc.t_id, c.c_id, c.c_name, d.d_name FROM tbl_teacher_courses tc JOIN tbl_courses c ON tc.c_id=c.c_id JOIN tbl_departments d ON c.d_id=d.d_id");
while ($r = $tc_res->fetch_assoc()) {
    $teacher_courses_map[$r['t_id']][] = $r;
}

// build student list (approved only)
$student_query = "SELECT u_id, u_first_name, u_last_name" .
                 ($hasDeptColumn ? ", u_department" : "") .
                 ($hasYearColumn ? ", u_year" : "") .
                 " FROM tbl_user WHERE u_type='Student' AND u_status='Approved'";
// optional filter by department or course (not implemented) can append WHERE
$students = $conn->query($student_query);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Evaluations</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .container { width: 95%; max-width: 1200px; }
        .form-section { background: rgba(255,255,255,0.05); padding:20px; border-radius:8px; margin-bottom:30px; }
        .form-section label { display:block; margin:8px 0 4px; color:#C5B358; font-weight:bold; }
        .form-section select, .form-section input[type=text] { width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; }
        .student-list { max-height: 300px; overflow-y: auto; border:1px solid #444; padding:10px; background: rgba(0,33,71,0.8); }
        .student-list label { display:block; color:white; margin:4px 0; }
        .btn-a { margin-top:15px; }
        .container label {
        color: #ffffff !important;
        display: block;
        margin-bottom: 5px;
    }
    select, input[type="text"], #studentList {
        color: #000000 !important;
        background-color: #ffffff !important;
        border-radius: 5px;
        padding: 8px;
    }
    #studentList label {
        color: #000000 !important; 
        padding: 5px;
        border-bottom: 1px solid #eee;
    }
    </style>
</head>
<body>
    <div class="container">
        <h1>Assign Evaluations to Students</h1>
        <?php if ($msg): ?>
            <div class="message success"><?php echo $msg; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-section">
                <label for="teacher">Teacher</label>
                <select name="teacher" id="teacher" required>
                    <option value="">-- choose teacher --</option>
                    <?php while($t = $teachers->fetch_assoc()): ?>
                        <option value="<?php echo $t['t_id']; ?>"><?php echo htmlspecialchars($t['u_first_name'].' '.$t['u_last_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <label for="course">Course (optional)</label>
                <select name="course" id="course">
                    <option value="0">-- any course --</option>
                    <?php // initial dump of all courses; will be filtered by JS when teacher selected ?>
                    <?php while($c = $all_courses->fetch_assoc()): ?>
                        <option value="<?php echo $c['c_id']; ?>"><?php echo htmlspecialchars($c['c_name'].' ('.$c['d_name'].')'); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-section">
                <label>Select Students to assign</label>
                <p style="color:white; font-size:0.9em;">You may type a name (or department/course) to narrow the list.</p>
                <input type="text" id="studentFilter" placeholder="filter students..." style="width:100%; padding:6px; margin-bottom:10px;">
                <div class="student-list" id="studentList">
                    <?php while($s = $students->fetch_assoc()): ?>
                        <label>
                            <input type="checkbox" name="students[]" value="<?php echo $s['u_id']; ?>"> <?php echo htmlspecialchars($s['u_first_name'].' '.$s['u_last_name']
                                . (isset($s['u_department']) && $s['u_department'] ? ' ['.$s['u_department'].']' : '')
                                . (isset($s['u_year']) && $s['u_year'] ? ' ('.$s['u_year'].')' : '')
                            ); ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <button type="submit" name="assign_eval" class="btn-a">Assign</button>
        </form>

        <script>
        document.getElementById('studentFilter').addEventListener('input', function () {
            const term = this.value.toLowerCase();
            document.querySelectorAll('#studentList label').forEach(lbl => {
                lbl.style.display = lbl.textContent.toLowerCase().includes(term) ? 'block' : 'none';
            });
        });

        // teacher-course filtering
        const teacherCourses = <?php echo json_encode($teacher_courses_map); ?>;
        document.getElementById('teacher').addEventListener('change', function() {
            const t = this.value;
            const courseSelect = document.getElementById('course');
            // clear options
            courseSelect.innerHTML = '<option value="0">-- any course --</option>';
            if (teacherCourses[t]) {
                teacherCourses[t].forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.c_id;
                    opt.textContent = c.c_name + (c.d_name ? ' ('+c.d_name+')' : '');
                    courseSelect.appendChild(opt);
                });
            } else {
                // no courses assigned
                const opt = document.createElement('option');
                opt.value = 0;
                opt.textContent = 'no courses for this teacher';
                courseSelect.appendChild(opt);
            }
        });
        </script>

        <div class="footer-actions" style="margin-top:30px;">
            <a href="admin_dash.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>