<?php
include 'db.php';
session_start();

if (isset($_GET['id']) && $_SESSION['u_type'] === 'Admin') {
    $id = $_GET['id'];

    // prevent erasure of the static admin
    $protectedEmail = 'admin@school.local';
    $check = $conn->prepare("SELECT u_email FROM tbl_user WHERE u_id = ?");
    $check->bind_param('i', $id);
    $check->execute();
    $res = $check->get_result();
    if ($row = $res->fetch_assoc()) {
        if ($row['u_email'] === $protectedEmail) {
            header("Location: admin_dash.php?msg=cannot_delete_protected");
            exit;
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM tbl_user WHERE u_id = ? AND u_status = 'Pending'");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: admin_dash.php?msg=rejected");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>