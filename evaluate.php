<?php
include 'db.php';
session_start();

// Security check
if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Student') {
    header('Location: login.php');
    exit;
}

// Get IDs from URL/Session
$u_id = $_SESSION['u_id'];
$e_id = isset($_GET['e_id']) ? (int)$_GET['e_id'] : null;

if ($e_id) {
    // load assignment record
    $eval_check = $conn->query("SELECT t_id, c_id FROM tbl_evaluations WHERE e_id = $e_id AND u_id = '$u_id'");
    if ($eval_check && $eval_check->num_rows > 0) {
        $row = $eval_check->fetch_assoc();
        $t_id = $row['t_id'];
        $assigned_course = $row['c_id'];
    } else {
        die("Assignment not found.");
    }
} else {
    $t_id = isset($_GET['t_id']) ? $_GET['t_id'] : null;
}

if (!$t_id) {
    die("Teacher ID missing.");
}

// Fetch Students from tbl_user by u_id
$student_result = $conn->query("SELECT u_first_name, u_last_name FROM tbl_user WHERE u_id = '$u_id'");
$student = $student_result->fetch_assoc();

// Get the t_id from tbl_teachers for this teacher
$teacher_check = $conn->query("SELECT t_id FROM tbl_teachers WHERE t_user_id = '$t_id' OR t_id = '$t_id'");
if ($teacher_check && $teacher_check->num_rows > 0) {
    $teacher_data = $teacher_check->fetch_assoc();
    $actual_t_id = $teacher_data['t_id'];
} else {
    $actual_t_id = $t_id;
}

// Fetch Teacher Details
$result = $conn->query("SELECT u_first_name, u_last_name FROM tbl_user WHERE u_id = '$t_id'");
if (!$result || $result->num_rows == 0) {
    $result = $conn->query("SELECT t_first_name AS u_first_name, t_last_name AS u_last_name FROM tbl_teachers WHERE t_id = '$t_id'");
}
$teacher = $result->fetch_assoc();

// Fetch ONLY courses assigned to this teacher
$courses = $conn->query("
    SELECT c.*, d.d_name FROM tbl_courses c
    JOIN tbl_teacher_courses tc ON c.c_id = tc.c_id
    JOIN tbl_departments d ON c.d_id = d.d_id
    WHERE tc.t_id = '$actual_t_id'
    ORDER BY d.d_name, c.c_name
");

// Fetch Questions
$questions = $conn->query("SELECT * FROM tbl_questions ORDER BY q_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Evaluate Teacher</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .selection-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #C5B358;
            margin-bottom: 30px;
        }
        .selection-card label {
            color: #C5B358;
            font-weight: bold;
            display: block;
            margin-bottom: 12px;
            font-size: 1.1rem;
        }
        .selection-card select {
            width: 100%;
            padding: 12px;
            background: rgba(0, 33, 71, 0.8);
            color: white;
            border: 1px solid #C5B358;
            border-radius: 6px;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .selection-card select:hover {
            background: rgba(0, 33, 71, 0.95);
            box-shadow: 0 0 10px rgba(197, 179, 88, 0.3);
        }
        .selection-card select:focus {
            outline: none;
            box-shadow: 0 0 15px rgba(197, 179, 88, 0.5);
        }
        .selection-card select option {
            background: #002147;
            color: white;
            padding: 10px;
        }
        .eval-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(0, 33, 71, 0.9);
            margin: 20px 0;
            border-radius: 8px;
            overflow: hidden;
        }
        .eval-table thead {
            background: #C5B358;
            color: #002147;
        }
        .eval-table th {
            padding: 15px;
            font-weight: bold;
            text-align: center;
        }
        .eval-table td {
            padding: 12px;
            border: 1px solid #444;
            color: white;
        }
        .eval-table td:first-child {
            color: #C5B358;
            font-weight: 500;
            text-align: left;
        }
        .eval-table input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #C5B358;
        }
        .eval-form button {
            background: #C5B358;
            color: #002147;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .eval-form button:hover {
            background: #dfc851;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Evaluating: <?php echo htmlspecialchars($teacher['u_first_name'] . " " . $teacher['u_last_name']); ?></h1>
        
        <form action="save_evaluation.php" method="POST" class="eval-form">
    <input type="hidden" name="t_id" value="<?php echo $t_id; ?>">
    <?php if (isset($e_id)): ?>
        <input type="hidden" name="e_id" value="<?php echo $e_id; ?>">
    <?php endif; ?>

        <div class="selection-card">
            <label for="c_id">📚 Select the Course you are evaluating:</label>
            <?php if (isset($assigned_course) && $assigned_course): ?>
                <?php // if course already assigned, show as readonly text and use hidden input ?>
                <?php
                // fetch course name
                $course_info = $conn->query("SELECT c.c_name, d.d_name FROM tbl_courses c LEFT JOIN tbl_departments d ON c.d_id = d.d_id WHERE c.c_id = $assigned_course")->fetch_assoc();
                $displayCourse = $course_info ? $course_info['c_name'] . (isset($course_info['d_name']) ? " (".$course_info['d_name'].")" : "") : 'Course #'.$assigned_course;
                ?>
                <p><?php echo htmlspecialchars($displayCourse); ?></p>
                <input type="hidden" name="c_id" value="<?php echo $assigned_course; ?>">
            <?php else: ?>
            <select name="c_id" id="c_id" required>
                <option value="">-- Choose Course --</option>
                <?php 
                if ($courses && $courses->num_rows > 0):
                    while($c = $courses->fetch_assoc()): 
                ?>
                    <option value="<?php echo htmlspecialchars($c['c_id']); ?>">
                        <?php echo htmlspecialchars($c['c_name']) . (isset($c['d_name']) ? " (" . htmlspecialchars($c['d_name']) . ")" : ""); ?>
                    </option>
                <?php 
                    endwhile;
                else:
                ?>
                    <option value="" disabled>No courses assigned to this teacher</option>
                <?php endif; ?>
            </select>
            <?php endif; ?>
        </div>

        <table class="eval-table">
            <thead>
                <tr>
                    <th>Question</th>
                    <th>5</th><th>4</th><th>3</th><th>2</th><th>1</th>
                </tr>
            </thead>
            <tbody>
                <?php while($question = $questions->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $question['q_text']; ?></td>
                    <?php for($i=5; $i>=1; $i--): ?>
                        <td style="text-align:center;">
                            <input type="radio" name="q<?php echo $question['q_id']; ?>" value="<?php echo $i; ?>" required>
                        </td>
                    <?php endfor; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <div style="text-align:center; margin-top:20px;">
            <button type="submit" class="btn-a">Submit Evaluation</button>
        </div>
    </form>
        <div class="footer-actions">   
            <a href="student_dash.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>