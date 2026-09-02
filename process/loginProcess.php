<?php

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /dpz-eims/auth/login.php");
    exit;
}

$employee_id = trim($_POST['id'] ?? '');
$password = $_POST['password'] ?? '';

if ($employee_id === '' || $password === '') {
    $_SESSION['error'] = "Please enter your Employee ID and password.";
    header("Location: /dpz-eims/auth/login.php");
    exit;
}

$stmt = $connected->prepare("SELECT u.employee_id, u.employee_name, u.password, u.role, d.department_name AS department FROM users u LEFT JOIN departments d ON u.department_id = d.department_id WHERE u.employee_id = ? LIMIT 1");

if (!$stmt) {
    $_SESSION['error'] = "Database error.";
    header("Location: /dpz-eims/auth/login.php");
    exit;
}

$stmt->bind_param("s", $employee_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $stmt->close();
    $_SESSION['error'] = "Invalid Employee ID or password.";
    header("Location: /dpz-eims/auth/login.php");
    exit;
}

$user = $result->fetch_assoc();

$stmt->close();

if (!password_verify($password, $user['password'])) {
    $_SESSION['error'] = "Invalid Employee ID or password.";
    header("Location: /dpz-eims/auth/login.php");
    exit;
}

session_regenerate_id(true);

$_SESSION['employee_id'] = $user['employee_id'];
$_SESSION['employee_name'] = $user['employee_name'];
$_SESSION['role'] = $user['role'];
$_SESSION['department'] = $user['department'];

header("Location: /dpz-eims/pages/common/dashboard.php");
exit;
