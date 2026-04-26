<?php
require_once 'db.php';

$conn = db();
require_valid_csrf('register.php');

$user_input = $_POST['username'] ?? '';
$pass_input = $_POST['password'] ?? '';
$user_input = trim($user_input);

if ($user_input === '' || $pass_input === '') {
    set_flash_message('Choose a username and password.');
    header('Location: ' . app_url('register.php'));
    exit();
}

$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $user_input);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    $check->close();
    set_flash_message('That username is already taken.');
    header('Location: ' . app_url('register.php'));
    exit();
}
$check->close();

$hashed_password = password_hash($pass_input, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $user_input, $hashed_password);
$created = $stmt->execute();
$stmt->close();

if (!$created) {
    set_flash_message('Registration failed. Please try again.');
    header('Location: ' . app_url('register.php'));
    exit();
}

set_flash_message('Registration successful. Please log in.');
header('Location: ' . app_url('login.php'));
exit();
?>
