<?php
include 'db.php';
session_start();

if (!isset($_SESSION['u_id']) || $_SESSION['u_type'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // don't allow anyone except the master email to delete the protected admin
    $protectedEmail = 'admin@school.local'; // must match value in db.php

    // fetch the email of the user that is about to be removed
    $q = $conn->prepare("SELECT u_email FROM tbl_user WHERE u_id = ?");
    $q->bind_param('i', $id);
    $q->execute();
    $res = $q->get_result();
    if ($row = $res->fetch_assoc()) {
        if ($row['u_email'] === $protectedEmail && (!isset($_SESSION['u_email']) || $_SESSION['u_email'] !== $protectedEmail)) {
            // disallowed: not the master user
            header('Location: manage_students.php?msg=cannot_delete_protected');
            exit;
        }
    }

    $stmt = $conn->prepare("DELETE FROM tbl_user WHERE u_id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header('Location: manage_students.php?msg=deleted');
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    header('Location: manage_students.php');
}

?>
