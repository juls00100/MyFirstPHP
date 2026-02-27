<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "eval2";
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ------------------------------------------------------------------
// ensure a permanent super‑admin account exists
// this user cannot be removed by normal UI operations
// change these constants to desired credentials before deployment
$defaultAdminEmail    = 'julios@gmail.com';
$defaultAdminPassword = password_hash('juliosGwapo@', PASSWORD_DEFAULT);
$defaultAdminFirst    = 'Super';
$defaultAdminLast     = 'Admin';

$stmt = $conn->prepare("SELECT u_id FROM tbl_user WHERE u_email = ?");
$stmt->bind_param("s", $defaultAdminEmail);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $insert = $conn->prepare(
        "INSERT INTO tbl_user (u_first_name,u_last_name,u_email,u_password,u_type,u_status) VALUES (?,?,?,?, 'Admin','Approved')"
    );
    $insert->bind_param("ssss", $defaultAdminFirst, $defaultAdminLast, $defaultAdminEmail, $defaultAdminPassword);
    $insert->execute();
}
// ------------------------------------------------------------------

?>





