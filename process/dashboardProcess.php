<?php

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

sesh();

$employee_id = $_SESSION['employee_id'] ?? '';
$employee_name = $_SESSION['employee_name'] ?? '';
$role = $_SESSION['role'] ?? '';

$today = date("Y-m-d");

if ($role === 'Employee') {

    $stmt = $connected->prepare("SELECT time_in, time_out, status FROM attendance WHERE employee_id = ? AND date = ?");
    $stmt->bind_param("ss", $employee_id, $today);
    $stmt->execute();
    $todayRow = $stmt->get_result()->fetch_assoc();

    $time_in_display = ($todayRow && !empty($todayRow['time_in'])) ? date("h:i A", strtotime($todayRow['time_in'])) : "--:-- --";
    $time_out_display = ($todayRow && !empty($todayRow['time_out'])) ? date("h:i A", strtotime($todayRow['time_out'])) : "--:-- --";
    $today_status = $todayRow['status'] ?? "Not yet timed in";
    $timed_out_yet = ($todayRow && !empty($todayRow['time_out']));

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM attendance WHERE employee_id = ? AND status = 'Late' AND MONTH(date) = MONTH(CURDATE()) AND YEAR(date) = YEAR(CURDATE())");
    $stmt->bind_param("s", $employee_id);
    $stmt->execute();
    $lateCount = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM leave_requests WHERE employee_id = ? AND status = 'Pending'");
    $stmt->bind_param("s", $employee_id);
    $stmt->execute();
    $pendingLeaves = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT d.document_name, d.uploaded_at, t.document_type_name FROM documents d LEFT JOIN document_types t ON d.document_type_id = t.document_type_id WHERE d.employee_id = ? ORDER BY d.uploaded_at DESC LIMIT 3");
    $stmt->bind_param("s", $employee_id);
    $stmt->execute();
    $documents = $stmt->get_result();

    $stmt = $connected->prepare("SELECT SUM(status = 'Present') AS present_count, SUM(status = 'Late') AS late_count, SUM(status = 'Day Off') AS dayoff_count, COUNT(*) AS total_count FROM attendance WHERE employee_id = ?");
    $stmt->bind_param("s", $employee_id);
    $stmt->execute();
    $summary = $stmt->get_result()->fetch_assoc();

    $presentCount = $summary['present_count'] ?? 0;
    $lateCountTotal = $summary['late_count'] ?? 0;
    $dayOffCount = $summary['dayoff_count'] ?? 0;
    $totalCount = $summary['total_count'] ?? 0;

    $presentPercent = $totalCount > 0 ? round(($presentCount / $totalCount) * 100) : 0;

    $stmt = $connected->prepare("SELECT date, time_in, time_out, status FROM attendance WHERE employee_id = ? ORDER BY date DESC LIMIT 2");
    $stmt->bind_param("s", $employee_id);
    $stmt->execute();
    $recentAttendance = $stmt->get_result();

    $stmt = $connected->prepare("SELECT u.employee_name, u.role, d.department_name AS department, u.hire_date FROM users u LEFT JOIN departments d ON u.department_id = d.department_id WHERE u.employee_id = ?");
    $stmt->bind_param("s", $employee_id);
    $stmt->execute();
    $personalInfo = $stmt->get_result()->fetch_assoc();
} elseif ($role === 'Manager') {

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM users WHERE role = 'Employee'");
    $stmt->execute();
    $totalEmployees = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM attendance a INNER JOIN users u ON a.employee_id = u.employee_id WHERE a.date = ? AND a.status = 'Present' AND u.role = 'Employee'");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $presentToday = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM attendance a INNER JOIN users u ON a.employee_id = u.employee_id WHERE a.date = ? AND a.status = 'Late' AND u.role = 'Employee'");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $lateToday = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM leave_requests l INNER JOIN users u ON l.employee_id = u.employee_id WHERE l.status = 'Pending' AND u.role = 'Employee'");
    $stmt->execute();
    $pendingLeaves = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT d.document_name, d.uploaded_at, t.document_type_name, d.employee_id, u.employee_name FROM documents d LEFT JOIN document_types t ON d.document_type_id = t.document_type_id LEFT JOIN users u ON d.employee_id = u.employee_id WHERE u.role = 'Employee' ORDER BY d.uploaded_at DESC LIMIT 3");
    $stmt->execute();
    $documents = $stmt->get_result();

    $stmt = $connected->prepare("SELECT SUM(a.status = 'Present') AS present_count, SUM(a.status = 'Late') AS late_count, SUM(a.status = 'Day Off') AS dayoff_count, COUNT(*) AS total_count FROM attendance a INNER JOIN users u ON a.employee_id = u.employee_id WHERE u.role = 'Employee'");
    $stmt->execute();
    $summary = $stmt->get_result()->fetch_assoc();

    $presentCount = $summary['present_count'] ?? 0;
    $lateCountTotal = $summary['late_count'] ?? 0;
    $dayOffCount = $summary['dayoff_count'] ?? 0;
    $totalCount = $summary['total_count'] ?? 0;

    $presentPercent = $totalCount > 0 ? round(($presentCount / $totalCount) * 100) : 0;

    $stmt = $connected->prepare("SELECT a.date, a.time_in, a.time_out, a.status, a.employee_id, u.employee_name FROM attendance a INNER JOIN users u ON a.employee_id = u.employee_id INNER JOIN (SELECT employee_id, MAX(attendance_id) AS latest_id FROM attendance GROUP BY employee_id) latest ON a.attendance_id = latest.latest_id WHERE u.role = 'Employee' ORDER BY a.date DESC, a.time_in DESC LIMIT 2");
    $stmt->execute();
    $recentAttendance = $stmt->get_result();

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM leave_requests l INNER JOIN users u ON l.employee_id = u.employee_id WHERE l.status = 'Approved' AND u.role = 'Employee'");
    $stmt->execute();
    $approvedLeaves = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM leave_requests l INNER JOIN users u ON l.employee_id = u.employee_id WHERE l.status = 'Rejected' AND u.role = 'Employee'");
    $stmt->execute();
    $rejectedLeaves = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM documents d INNER JOIN users u ON d.employee_id = u.employee_id WHERE u.role = 'Employee'");
    $stmt->execute();
    $totalDocuments = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    $stmt = $connected->prepare("SELECT COUNT(*) AS total FROM users WHERE role = 'Employee' AND status = 'Active'");
    $stmt->execute();
    $activeEmployees = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
}
