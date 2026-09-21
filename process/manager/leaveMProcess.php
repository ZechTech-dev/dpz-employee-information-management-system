<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

class LeaveManagement
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function countRequests()
    {
        $query = "
            SELECT COUNT(*) AS total
            FROM leave_requests lr
            INNER JOIN users u
                ON lr.employee_id = u.employee_id
        ";

        $result = $this->db->query($query);

        return (int) $result->fetch_assoc()['total'];
    }

    public function getRequests($limit, $offset)
    {
        $stmt = $this->db->prepare("
            SELECT
                lr.request_id,
                lr.employee_id,
                u.employee_name,
                u.profile_picture,
                lr.leave_type,
                lr.start_date,
                lr.end_date,
                lr.reason,
                lr.status,
                lr.decision_reason,
                lr.applied_at
            FROM leave_requests lr
            INNER JOIN users u
                ON lr.employee_id = u.employee_id
            ORDER BY lr.applied_at DESC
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

    public function getRequestStatus($request_id)
    {
        $stmt = $this->db->prepare("
            SELECT status
            FROM leave_requests
            WHERE request_id = ?
        ");

        $stmt->bind_param(
            "i",
            $request_id
        );

        $stmt->execute();

        $request = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $request;
    }

    public function updateRequest(
        $request_id,
        $decision,
        $reason,
        $manager_id
    ) {
        $stmt = $this->db->prepare("
            UPDATE leave_requests
            SET
                status = ?,
                decision_reason = ?,
                approved_by = ?
            WHERE request_id = ?
            AND status = 'Pending'
        ");

        $stmt->bind_param(
            "sssi",
            $decision,
            $reason,
            $manager_id,
            $request_id
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }
}

$leave = new LeaveManagement($connected);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $recordsPerPage = 15;

    $page = isset($_GET['page'])
        ? (int) $_GET['page']
        : 1;

    if ($page < 1) {
        $page = 1;
    }

    $totalRecords = $leave->countRequests();

    $totalPages = max(
        1,
        ceil($totalRecords / $recordsPerPage)
    );

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $recordsPerPage;

    $result = $leave->getRequests(
        $recordsPerPage,
        $offset
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $request_id = $_POST['request_id'] ?? '';
    $decision = $_POST['decision'] ?? '';
    $reason = trim($_POST['decision_reason'] ?? '');
    $manager_id = $_SESSION['employee_id'] ?? '';

    header('Content-Type: application/json');

    if (!$request_id || !$decision || !$manager_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing required information.'
        ]);
        exit;
    }

    if ($decision === 'Rejected' && $reason === '') {
        echo json_encode([
            'success' => false,
            'message' => 'A reason is required when rejecting a leave request.'
        ]);
        exit;
    }

    if (!in_array($decision, ['Approved', 'Rejected'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid decision.'
        ]);
        exit;
    }

    $request = $leave->getRequestStatus($request_id);

    if (!$request) {
        echo json_encode([
            'success' => false,
            'message' => 'Leave request not found.'
        ]);
        exit;
    }

    if ($request['status'] !== 'Pending') {
        echo json_encode([
            'success' => false,
            'message' => 'This request has already been processed.'
        ]);
        exit;
    }

    if ($decision === 'Approved' && $reason === '') {
        $reason = null;
    }

    if ($leave->updateRequest(
        $request_id,
        $decision,
        $reason,
        $manager_id
    )) {
        echo json_encode([
            'success' => true,
            'message' => 'Leave request ' . strtolower($decision) . ' successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update leave request.'
        ]);
    }

    exit;
}
