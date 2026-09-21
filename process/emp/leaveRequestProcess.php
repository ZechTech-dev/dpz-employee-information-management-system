<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

class LeaveRequest
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function submit($employee_id, $leave_type, $start_date, $end_date, $reason)
    {
        $stmt = $this->db->prepare("
            INSERT INTO leave_requests
            (
                employee_id,
                leave_type,
                start_date,
                end_date,
                reason,
                status
            )
            VALUES (?, ?, ?, ?, ?, 'Pending')
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sssss",
            $employee_id,
            $leave_type,
            $start_date,
            $end_date,
            $reason
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    public function countRequests($employee_id, $status, $year)
    {
        $where = "WHERE employee_id = ?";
        $params = [$employee_id];
        $types = "s";

        if ($status !== 'allRequest') {

            $statusValue = str_replace('Request', '', $status);

            if ($statusValue === 'approved') {
                $statusValue = 'Approved';
            } elseif ($statusValue === 'pending') {
                $statusValue = 'Pending';
            } elseif ($statusValue === 'rejected') {
                $statusValue = 'Rejected';
            }

            $where .= " AND status = ?";
            $params[] = $statusValue;
            $types .= "s";
        }

        $where .= " AND YEAR(applied_at) = ?";
        $params[] = $year;
        $types .= "i";

        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM leave_requests
            $where
        ");

        $stmt->bind_param($types, ...$params);
        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        $stmt->close();

        return (int) $row['total'];
    }

    public function getRequests($employee_id, $status, $year, $limit, $offset)
    {
        $where = "WHERE employee_id = ?";
        $params = [$employee_id];
        $types = "s";

        if ($status !== 'allRequest') {

            $statusValue = str_replace('Request', '', $status);

            if ($statusValue === 'approved') {
                $statusValue = 'Approved';
            } elseif ($statusValue === 'pending') {
                $statusValue = 'Pending';
            } elseif ($statusValue === 'rejected') {
                $statusValue = 'Rejected';
            }

            $where .= " AND status = ?";
            $params[] = $statusValue;
            $types .= "s";
        }

        $where .= " AND YEAR(applied_at) = ?";
        $params[] = $year;
        $types .= "i";

        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";

        $stmt = $this->db->prepare("
            SELECT
                request_id,
                employee_id,
                leave_type,
                start_date,
                end_date,
                reason,
                status,
                approved_by,
                applied_at
            FROM leave_requests
            $where
            ORDER BY applied_at DESC
            LIMIT ? OFFSET ?
        ");

        $stmt->bind_param($types, ...$params);
        $stmt->execute();

        return $stmt->get_result();
    }

    public function getStats($employee_id)
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(status = 'Pending') AS pending,
                SUM(status = 'Approved') AS approved,
                SUM(status = 'Rejected') AS rejected
            FROM leave_requests
            WHERE employee_id = ?
        ");

        $stmt->bind_param("s", $employee_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $stats = $result->fetch_assoc();

        $stmt->close();

        return $stats;
    }
}

$leave = new LeaveRequest($connected);

$employee_id = $_SESSION['employee_id'];
$limit = 15;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    header('Content-Type: application/json; charset=utf-8');

    $leave_type = trim($_POST['leave_type'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (
        empty($leave_type) ||
        empty($start_date) ||
        empty($end_date) ||
        empty($reason)
    ) {
        echo json_encode([
            'success' => false,
            'message' => 'Please complete all fields.'
        ]);
        exit;
    }

    if ($end_date < $start_date) {
        echo json_encode([
            'success' => false,
            'message' => 'End date cannot be before start date.'
        ]);
        exit;
    }

    if (!$leave->submit(
        $employee_id,
        $leave_type,
        $start_date,
        $end_date,
        $reason
    )) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save leave request.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Leave request submitted successfully.'
    ]);

    exit;
}

$status = $_GET['status'] ?? 'allRequest';

$year = isset($_GET['year'])
    ? (int) $_GET['year']
    : (int) date('Y');

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

$totalRows = $leave->countRequests(
    $employee_id,
    $status,
    $year
);

$numberOfRequests = $totalRows;

$totalPages = max(
    1,
    (int) ceil($totalRows / $limit)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

$leaveResult = $leave->getRequests(
    $employee_id,
    $status,
    $year,
    $limit,
    $offset
);

$stats = $leave->getStats($employee_id);

$totalLeaveRequests = (int) ($stats['total'] ?? 0);
$pendingLeaves = (int) ($stats['pending'] ?? 0);
$approvedLeaves = (int) ($stats['approved'] ?? 0);
$rejectedLeaves = (int) ($stats['rejected'] ?? 0);
