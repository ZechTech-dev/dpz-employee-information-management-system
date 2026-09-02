<?php

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

sesh();

$name = $_SESSION['name'] ?? '';
$role = $_SESSION['role'] ?? '';
$employee_id = $_SESSION['employee_id'] ?? '';

$location = $_SERVER['REQUEST_URI'];

if (str_contains($location, 'docUpload')) {

    $headerpage = 'Document Upload';
} elseif (str_contains($location, 'document')) {

    $headerpage = 'Document Management';
} elseif (str_contains($location, 'attendanceM')) {

    $headerpage = 'Attendance Management';
} elseif (str_contains($location, 'attendanceList')) {

    $headerpage = 'Attendance List';
} elseif (str_contains($location, 'attendance')) {

    $headerpage = 'Attendance';
} elseif (str_contains($location, 'leave')) {

    $headerpage = 'Leave Management';
} elseif (str_contains($location, 'empMlist')) {

    $headerpage = 'Employee Management';
} elseif (str_contains($location, 'dashboard')) {

    $headerpage = 'Dashboard';
} else {

    $headerpage = 'Dashboard';
}

// Default picture
$profileImage = 'default-picture.jpg';


// Get logged-in user's profile picture (no process file for sidebar)
$stmt = $connected->prepare("
    SELECT profile_picture
    FROM users
    WHERE employee_id = ?
");

$stmt->bind_param("s", $employee_id);
$stmt->execute();

$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {

    if (!empty($user['profile_picture'])) {
        $profileImage = $user['profile_picture'];
    }
}

$stmt->close();

?>
<header class="main-header">

    <div class="servisis-page-heading">
        <h1><?= $headerpage ?></h1>
        <span>Staff Information System</span>
    </div>



</header>