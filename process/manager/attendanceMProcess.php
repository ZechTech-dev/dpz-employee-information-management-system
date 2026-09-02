<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

$recordsPerPage = 15;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if ($page < 1) {
    $page = 1;
}

$countQuery = "
    SELECT COUNT(*) AS total
    FROM attendance a
    LEFT JOIN users u ON a.employee_id = u.employee_id
";

$countResult = $connected->query($countQuery);
$totalRecords = $countResult->fetch_assoc()['total'];

$totalPages = max(1, ceil($totalRecords / $recordsPerPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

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
    LEFT JOIN users u ON a.employee_id = u.employee_id
    ORDER BY a.date DESC, a.employee_id ASC
    LIMIT $recordsPerPage OFFSET $offset
";

$attendanceResult = $connected->query($query);
