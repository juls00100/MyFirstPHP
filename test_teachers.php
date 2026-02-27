<?php
include 'db.php';

echo "Testing teacher query:<br>";

// Query all teachers
$teachers = $conn->query("SELECT * FROM tbl_teachers ORDER BY t_id DESC");

if ($teachers) {
    echo "Total teachers found: " . $teachers->num_rows . "<br><br>";
    
    if ($teachers->num_rows > 0) {
        while($row = $teachers->fetch_assoc()) {
            echo "ID: " . $row['t_id'] . " | Name: " . $row['t_first_name'] . " " . $row['t_last_name'] . " | Department: " . $row['t_department'] . "<br>";
        }
    } else {
        echo "No teachers found.";
    }
} else {
    echo "Query failed: " . $conn->error;
}

// Also check tbl_user for Teacher type users
echo "<br><br>Checking tbl_user for Teacher accounts:<br>";
$user_result = $conn->query("SELECT * FROM tbl_user WHERE u_type = 'Teacher'");
if ($user_result) {
    echo "Total teacher accounts in tbl_user: " . $user_result->num_rows . "<br>";
    while($urow = $user_result->fetch_assoc()) {
        echo "ID: " . $urow['u_id'] . " | Name: " . $urow['u_first_name'] . " " . $urow['u_last_name'] . " | Email: " . $urow['u_email'] . "<br>";
    }
} else {
    echo "Query failed: " . $conn->error;
}
?>
