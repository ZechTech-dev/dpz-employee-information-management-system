<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {

        $employee_id = $_POST['employee_id'] ?? '';
        $employee_name = $_POST['employee_name'] ?? '';
        $role = $_POST['role'] ?? '';
        $department_id = $_POST['department_id'] ?? '';
        $email = $_POST['email'] ?? '';
        $status = $_POST['status'] ?? '';
        $hire_date = $_POST['hire_date'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($employee_id) || empty($employee_name) || empty($role) || empty($department_id) || empty($email) || empty($status) || empty($hire_date) || empty($password)) {
            echo json_encode([
                'success' => false,
                'message' => 'Please complete all required fields.'
            ]);
            exit;
        }

        $stmt = $connected->prepare("SELECT employee_id FROM users WHERE employee_id = ?");
        $stmt->bind_param("s", $employee_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Employee ID already exists.'
            ]);
            exit;
        }

        $stmt->close();

        $stmt = $connected->prepare("SELECT department_id FROM departments WHERE department_id = ?");
        $stmt->bind_param("i", $department_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid department selected.'
            ]);
            exit;
        }

        $stmt->close();

        $profile_picture = 'default-picture.jpg';

        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to upload profile picture.'
                ]);
                exit;
            }

            $extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, ['jpg', 'jpeg', 'png'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid profile picture format.'
                ]);
                exit;
            }

            if ($_FILES['profile_picture']['size'] > 5 * 1024 * 1024) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Profile picture must be 5MB or smaller.'
                ]);
                exit;
            }

            $uploadDirectory = __DIR__ . '/../../uploads/profile/';

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0777, true);
            }

            $profile_picture = $employee_id . '_' . uniqid() . '.' . $extension;

            if (!move_uploaded_file(
                $_FILES['profile_picture']['tmp_name'],
                $uploadDirectory . $profile_picture
            )) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to save profile picture.'
                ]);
                exit;
            }
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $connected->prepare("
            INSERT INTO users
            (employee_id, employee_name, role, department_id, email, status, hire_date, password, profile_picture)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssisssss",
            $employee_id,
            $employee_name,
            $role,
            $department_id,
            $email,
            $status,
            $hire_date,
            $hashedPassword,
            $profile_picture
        );

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Employee added successfully.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to add employee.'
            ]);
        }

        exit;
    }

    if ($action === 'edit') {

        $original_employee_id = $_POST['original_employee_id'] ?? '';
        $employee_id = $_POST['employee_id'] ?? '';
        $employee_name = $_POST['employee_name'] ?? '';
        $role = $_POST['role'] ?? '';
        $department_id = $_POST['department_id'] ?? '';
        $email = $_POST['email'] ?? '';
        $status = $_POST['status'] ?? '';
        $hire_date = $_POST['hire_date'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($original_employee_id) || empty($employee_id) || empty($employee_name) || empty($role) || empty($department_id) || empty($email) || empty($status) || empty($hire_date)) {
            echo json_encode([
                'success' => false,
                'message' => 'Please complete all required fields.'
            ]);
            exit;
        }

        if ($employee_id !== $original_employee_id) {

            $stmt = $connected->prepare("SELECT employee_id FROM users WHERE employee_id = ?");
            $stmt->bind_param("s", $employee_id);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Employee ID already exists.'
                ]);
                exit;
            }

            $stmt->close();
        }

        $stmt = $connected->prepare("SELECT department_id FROM departments WHERE department_id = ?");
        $stmt->bind_param("i", $department_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid department selected.'
            ]);
            exit;
        }

        $stmt->close();

        $fields = [
            'employee_id = ?',
            'employee_name = ?',
            'role = ?',
            'department_id = ?',
            'email = ?',
            'status = ?',
            'hire_date = ?'
        ];

        $params = [
            $employee_id,
            $employee_name,
            $role,
            $department_id,
            $email,
            $status,
            $hire_date
        ];

        $types = "sssisss";

        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to upload profile picture.'
                ]);
                exit;
            }

            $extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, ['jpg', 'jpeg', 'png'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid profile picture format.'
                ]);
                exit;
            }

            if ($_FILES['profile_picture']['size'] > 5 * 1024 * 1024) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Profile picture must be 5MB or smaller.'
                ]);
                exit;
            }

            $uploadDirectory = __DIR__ . '/../../uploads/profile/';

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0777, true);
            }

            $profile_picture = $employee_id . '_' . uniqid() . '.' . $extension;

            if (!move_uploaded_file(
                $_FILES['profile_picture']['tmp_name'],
                $uploadDirectory . $profile_picture
            )) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to save profile picture.'
                ]);
                exit;
            }

            $fields[] = 'profile_picture = ?';
            $params[] = $profile_picture;
            $types .= "s";
        }

        if (!empty($password)) {
            $fields[] = 'password = ?';
            $params[] = password_hash($password, PASSWORD_DEFAULT);
            $types .= "s";
        }

        $params[] = $original_employee_id;
        $types .= "s";

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE employee_id = ?";

        $stmt = $connected->prepare($sql);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Employee information updated successfully.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to update employee information.'
            ]);
        }

        exit;
    }

    if ($action === 'delete') {

        $employee_id = $_POST['employee_id'] ?? '';

        if (empty($employee_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Employee ID is required.'
            ]);
            exit;
        }

        $stmt = $connected->prepare("DELETE FROM users WHERE employee_id = ?");
        $stmt->bind_param("s", $employee_id);

        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Employee deleted successfully.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to delete employee.'
            ]);
        }

        exit;
    }
}

if (isset($_GET['employee_id'])) {

    header('Content-Type: application/json');

    $employee_id = $_GET['employee_id'];

    $stmt = $connected->prepare("
        SELECT
            u.employee_id,
            u.employee_name,
            u.role,
            u.department_id,
            d.department_name AS department,
            u.email,
            u.status,
            u.hire_date,
            u.profile_picture
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.department_id
        WHERE u.employee_id = ?
    ");

    $stmt->bind_param("s", $employee_id);
    $stmt->execute();

    echo json_encode($stmt->get_result()->fetch_assoc());

    exit;
}

$stmt = $connected->prepare("
    SELECT
        u.employee_id,
        u.employee_name,
        u.role,
        u.department_id,
        d.department_name AS department,
        u.email,
        u.status,
        u.hire_date,
        u.profile_picture
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.department_id
    ORDER BY u.employee_id ASC
");

$stmt->execute();
$result = $stmt->get_result();

$departments = [];

$stmt = $connected->prepare("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name ASC
");

$stmt->execute();

$departmentResult = $stmt->get_result();

while ($department = $departmentResult->fetch_assoc()) {
    $departments[] = $department;
}
