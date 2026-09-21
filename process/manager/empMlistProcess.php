<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

class Employee
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function exists($employee_id)
    {
        $stmt = $this->db->prepare("
            SELECT employee_id
            FROM users
            WHERE employee_id = ?
        ");

        $stmt->bind_param("s", $employee_id);
        $stmt->execute();

        $exists = $stmt->get_result()->num_rows > 0;

        $stmt->close();

        return $exists;
    }

    public function departmentExists($department_id)
    {
        $stmt = $this->db->prepare("
            SELECT department_id
            FROM departments
            WHERE department_id = ?
        ");

        $stmt->bind_param("i", $department_id);
        $stmt->execute();

        $exists = $stmt->get_result()->num_rows > 0;

        $stmt->close();

        return $exists;
    }

    public function add(
        $employee_id,
        $employee_name,
        $role,
        $department_id,
        $email,
        $status,
        $hire_date,
        $password,
        $profile_picture
    ) {
        $stmt = $this->db->prepare("
            INSERT INTO users
            (
                employee_id,
                employee_name,
                role,
                department_id,
                email,
                status,
                hire_date,
                password,
                profile_picture
            )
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
            $password,
            $profile_picture
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    public function update(
        $original_employee_id,
        $employee_id,
        $employee_name,
        $role,
        $department_id,
        $email,
        $status,
        $hire_date,
        $password,
        $profile_picture = null
    ) {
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

        if ($profile_picture !== null) {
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

        $sql = "
            UPDATE users
            SET " . implode(', ', $fields) . "
            WHERE employee_id = ?
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->bind_param(
            $types,
            ...$params
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    public function delete($employee_id)
    {
        $stmt = $this->db->prepare("
            DELETE FROM users
            WHERE employee_id = ?
        ");

        $stmt->bind_param(
            "s",
            $employee_id
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    public function getEmployee($employee_id)
    {
        $stmt = $this->db->prepare("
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
            LEFT JOIN departments d
                ON u.department_id = d.department_id
            WHERE u.employee_id = ?
        ");

        $stmt->bind_param(
            "s",
            $employee_id
        );

        $stmt->execute();

        $result = $stmt->get_result();
        $employee = $result->fetch_assoc();

        $stmt->close();

        return $employee;
    }

    public function getEmployees($limit, $offset)
    {
        $stmt = $this->db->prepare("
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
            LEFT JOIN departments d
                ON u.department_id = d.department_id
            ORDER BY u.employee_id ASC
            LIMIT ? OFFSET ?
        ");

        $stmt->bind_param(
            "ii",
            $limit,
            $offset
        );

        $stmt->execute();

        return $stmt->get_result();
    }

    public function getDepartments()
    {
        $stmt = $this->db->prepare("
            SELECT
                department_id,
                department_name
            FROM departments
            ORDER BY department_name ASC
        ");

        $stmt->execute();

        $result = $stmt->get_result();

        $departments = [];

        while ($department = $result->fetch_assoc()) {
            $departments[] = $department;
        }

        $stmt->close();

        return $departments;
    }

    public function countEmployees()
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM users
        ");

        $stmt->execute();

        $total = $stmt->get_result()->fetch_assoc()['total'];

        $stmt->close();

        return (int) $total;
    }
}

$employee = new Employee($connected);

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

        if (
            empty($employee_id) ||
            empty($employee_name) ||
            empty($role) ||
            empty($department_id) ||
            empty($email) ||
            empty($status) ||
            empty($hire_date) ||
            empty($password)
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'Please complete all required fields.'
            ]);
            exit;
        }

        if ($employee->exists($employee_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Employee ID already exists.'
            ]);
            exit;
        }

        if (!$employee->departmentExists($department_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid department selected.'
            ]);
            exit;
        }

        $profile_picture = 'default-picture.jpg';

        if (
            isset($_FILES['profile_picture']) &&
            $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to upload profile picture.'
                ]);
                exit;
            }

            $extension = strtolower(
                pathinfo(
                    $_FILES['profile_picture']['name'],
                    PATHINFO_EXTENSION
                )
            );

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

            $profile_picture =
                $employee_id . '_' . uniqid() . '.' . $extension;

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

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        if ($employee->add(
            $employee_id,
            $employee_name,
            $role,
            $department_id,
            $email,
            $status,
            $hire_date,
            $hashedPassword,
            $profile_picture
        )) {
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

        $original_employee_id =
            $_POST['original_employee_id'] ?? '';

        $employee_id =
            $_POST['employee_id'] ?? '';

        $employee_name =
            $_POST['employee_name'] ?? '';

        $role =
            $_POST['role'] ?? '';

        $department_id =
            $_POST['department_id'] ?? '';

        $email =
            $_POST['email'] ?? '';

        $status =
            $_POST['status'] ?? '';

        $hire_date =
            $_POST['hire_date'] ?? '';

        $password =
            $_POST['password'] ?? '';

        if (
            empty($original_employee_id) ||
            empty($employee_id) ||
            empty($employee_name) ||
            empty($role) ||
            empty($department_id) ||
            empty($email) ||
            empty($status) ||
            empty($hire_date)
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'Please complete all required fields.'
            ]);
            exit;
        }

        if (
            $employee_id !== $original_employee_id &&
            $employee->exists($employee_id)
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'Employee ID already exists.'
            ]);
            exit;
        }

        if (!$employee->departmentExists($department_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid department selected.'
            ]);
            exit;
        }

        $profile_picture = null;

        if (
            isset($_FILES['profile_picture']) &&
            $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to upload profile picture.'
                ]);
                exit;
            }

            $extension = strtolower(
                pathinfo(
                    $_FILES['profile_picture']['name'],
                    PATHINFO_EXTENSION
                )
            );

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

            $profile_picture =
                $employee_id . '_' . uniqid() . '.' . $extension;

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

        if ($employee->update(
            $original_employee_id,
            $employee_id,
            $employee_name,
            $role,
            $department_id,
            $email,
            $status,
            $hire_date,
            $password,
            $profile_picture
        )) {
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

        if ($employee->delete($employee_id)) {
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

    echo json_encode(
        $employee->getEmployee($employee_id)
    );

    exit;
}

$departments = $employee->getDepartments();

$recordsPerPage = 20;

$page = isset($_GET['page'])
    ? (int) $_GET['page']
    : 1;

if ($page < 1) {
    $page = 1;
}

$totalRecords = $employee->countEmployees();

$totalPages = max(
    1,
    ceil($totalRecords / $recordsPerPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

$result = $employee->getEmployees(
    $recordsPerPage,
    $offset
);
