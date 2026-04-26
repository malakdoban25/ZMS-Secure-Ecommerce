<?php
require_once 'db.php';

$con = db();
require_valid_csrf('contact.php');

$fname = trim($_POST["fname"] ?? '');
$lname = trim($_POST["lname"] ?? '');
$mail = trim($_POST["mail"] ?? '');
$subject = trim($_POST["subject"] ?? '');
$message = trim($_POST["message"] ?? '');

$stmt = $con->prepare("
    INSERT INTO messagedata (fname, lname, mail, subject, message)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param("sssss", $fname, $lname, $mail, $subject, $message);
$result = $stmt->execute();


if ($result) {
    set_flash_message('Thank you, ' . $fname . '. ZMS received your visit request.');
    header('Location: ' . app_url('contact.php'));
    exit();
} else {
    set_flash_message('Submission failed. Please try again.');
    header('Location: ' . app_url('contact.php'));
    exit();
}

$stmt->close();
?>
