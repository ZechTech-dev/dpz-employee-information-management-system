<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

class Attendance
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getTotalRecords()
    {
        $query = "
            SELECT COUNT(*) AS total
            FROM attendance a
            LEFT JOIN users u
                ON a.employee_id = u.employee_id
        ";

        $result = $this->db->query($query);

        return (int) $result->fetch_assoc()['total'];
    }

    public function getRecords($limit, $offset)
    {
        $query = "
            SELECT
                a.attendance_id,
                a.employee_id,
                u.employee_name,
                u.profile_picture,
                a.date,
                a.time_in,
                a.break_in,
                a.break_out,
                a.time_out,
                a.total_hours,
                a.status
            FROM attendance a
            LEFT JOIN users u
                ON a.employee_id = u.employee_id
            ORDER BY a.date DESC, a.employee_id ASC
            LIMIT ? OFFSET ?
        ";

        $stmt = $this->db->prepare($query);

        $stmt->bind_param(
            "ii",
            $limit,
            $offset
        );

        $stmt->execute();

        return $stmt->get_result();
    }
}

$attendance = new Attendance($connected);

$recordsPerPage = 20;

$page = isset($_GET['page'])
    ? (int) $_GET['page']
    : 1;

if ($page < 1) {
    $page = 1;
}

$totalRecords = $attendance->getTotalRecords();

$totalPages = max(
    1,
    ceil($totalRecords / $recordsPerPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

$attendanceResult = $attendance->getRecords(
    $recordsPerPage,
    $offset
);
