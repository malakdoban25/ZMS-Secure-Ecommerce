<?php
require_once 'db.php';

$conn = db();
require_valid_csrf('login.php');
$user_input = $_POST['username'] ?? '';
$pass_input = $_POST['password'] ?? '';

$user_input = trim($user_input);

if ($user_input === '' || $pass_input === '') {
    set_flash_message('Enter your username and password.');
    header('Location: ' . app_url('login.php'));
    exit();
}

$stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
$stmt->bind_param("s", $user_input);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

if (!$user_data || !password_verify($pass_input, $user_data['password'])) {
    set_flash_message('Invalid username or password.');
    header('Location: ' . app_url('login.php'));
    exit();
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user_data['id'];
$_SESSION['username'] = $user_data['username'];

header('Location: ' . app_url('profile.php'));
exit();
?>
