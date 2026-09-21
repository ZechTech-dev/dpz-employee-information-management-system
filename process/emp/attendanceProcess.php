<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

date_default_timezone_set('Asia/Manila');

sesh();

$employee_id = $_SESSION['employee_id'] ?? '';

class Attendance
{
    private $connection;

    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    public function getAttendance($employee_id, $date)
    {
        $stmt = $this->connection->prepare("
            SELECT *
            FROM attendance
            WHERE employee_id = ? AND date = ?
            LIMIT 1
        ");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param(
            "ss",
            $employee_id,
            $date
        );

        if (!$stmt->execute()) {
            return null;
        }

        return $stmt->get_result()->fetch_assoc();
    }

    public function insertAttendance($employee_id, $date, $time_in, $status, $late_minutes)
    {
        $stmt = $this->connection->prepare("INSERT INTO attendance (employee_id, date, time_in, late_minutes, status) VALUES (?, ?, ?, ?, ?) ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sssis",
            $employee_id,
            $date,
            $time_in,
            $late_minutes,
            $status
        );

        return $stmt->execute();
    }

    public function updateTimeIn(
        $employee_id,
        $date,
        $time_in,
        $status,
        $late_minutes
    ) {
        $stmt = $this->connection->prepare("
            UPDATE attendance
            SET
                time_in = ?,
                late_minutes = ?,
                status = ?
            WHERE employee_id = ? AND date = ?
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sisss",
            $time_in,
            $late_minutes,
            $status,
            $employee_id,
            $date
        );

        return $stmt->execute();
    }

    public function updateBreakIn(
        $employee_id,
        $date,
        $break_in
    ) {
        $stmt = $this->connection->prepare("
            UPDATE attendance
            SET break_in = ?
            WHERE employee_id = ? AND date = ?
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sss",
            $break_in,
            $employee_id,
            $date
        );

        return $stmt->execute();
    }

    public function updateBreakOut(
        $employee_id,
        $date,
        $break_out
    ) {
        $stmt = $this->connection->prepare("
            UPDATE attendance
            SET break_out = ?
            WHERE employee_id = ? AND date = ?
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sss",
            $break_out,
            $employee_id,
            $date
        );

        return $stmt->execute();
    }

    public function updateTimeOut(
        $employee_id,
        $date,
        $time_out
    ) {
        $stmt = $this->connection->prepare("
        UPDATE attendance
        SET time_out = ?
        WHERE employee_id = ? AND date = ?
    ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sss",
            $time_out,
            $employee_id,
            $date
        );

        return $stmt->execute();
    }
    public function getTodayAttendance($employee_id, $date)
    {
        $stmt = $this->connection->prepare("
            SELECT
                time_in,
                time_out,
                break_in,
                break_out,
                status
            FROM attendance
            WHERE employee_id = ? AND date = ?
            LIMIT 1
        ");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param(
            "ss",
            $employee_id,
            $date
        );

        if (!$stmt->execute()) {
            return null;
        }

        return $stmt->get_result()->fetch_assoc();
    }

    public function getTotalRows($employee_id)
    {
        $stmt = $this->connection->prepare("
            SELECT COUNT(*) AS total
            FROM attendance
            WHERE employee_id = ?
        ");

        if (!$stmt) {
            return 0;
        }

        $stmt->bind_param(
            "s",
            $employee_id
        );

        if (!$stmt->execute()) {
            return 0;
        }

        $result = $stmt->get_result()->fetch_assoc();

        return (int) ($result['total'] ?? 0);
    }

    public function getAttendanceRecords(
        $employee_id,
        $limit,
        $offset
    ) {
        $stmt = $this->connection->prepare("
            SELECT
                attendance_id,
                date,
                time_in,
                time_out,
                break_in,
                break_out,
                status,
                break_hours,
                total_hours,
                overtime_hours
            FROM attendance
            WHERE employee_id = ?
            ORDER BY date DESC
            LIMIT ? OFFSET ?
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "sii",
            $employee_id,
            $limit,
            $offset
        );

        if (!$stmt->execute()) {
            return false;
        }

        return $stmt->get_result();
    }
}

$attendance = new Attendance($connected);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    header('Content-Type: application/json; charset=utf-8');

    $action = $_POST['action'] ?? '';

    if (empty($employee_id)) {
        echo json_encode([
            'success' => false,
            'message' => 'Employee session not found.'
        ]);
        exit;
    }

    if ($action === 'time_in') {

        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        if ($currentTime < '07:00:00') {
            echo json_encode([
                'success' => false,
                'message' => 'Time in starts at 7:00 AM.'
            ]);
            exit;
        }

        $row = $attendance->getAttendance(
            $employee_id,
            $today
        );

        if ($row && !empty($row['time_in'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You have already timed in.'
            ]);
            exit;
        }

        $status = 'Present';
        $late_minutes = 0;

        $scheduledTime = strtotime(
            $today . ' 08:00:00'
        );

        $actualTime = strtotime(
            $today . ' ' . $currentTime
        );

        if ($actualTime > $scheduledTime) {

            $late_minutes = (int) floor(
                ($actualTime - $scheduledTime) / 60
            );

            $status = 'Late';
        }

        if ($row) {

            $success = $attendance->updateTimeIn(
                $employee_id,
                $today,
                $currentTime,
                $status,
                $late_minutes
            );
        } else {

            $success = $attendance->insertAttendance(
                $employee_id,
                $today,
                $currentTime,
                $status,
                $late_minutes
            );
        }

        if (!$success) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save time in.'
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'time_in' => date(
                'h:i A',
                strtotime($currentTime)
            ),
            'status' => $status,
            'late_minutes' => $late_minutes
        ]);

        exit;
    }

    if ($action === 'break_in') {

        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        $row = $attendance->getAttendance(
            $employee_id,
            $today
        );

        if (!$row || empty($row['time_in'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You need to time in first.'
            ]);
            exit;
        }

        if (!empty($row['time_out'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You have already timed out.'
            ]);
            exit;
        }

        if (!empty($row['break_in'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Break has already started.'
            ]);
            exit;
        }

        $success = $attendance->updateBreakIn(
            $employee_id,
            $today,
            $currentTime
        );

        if (!$success) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to start break.'
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'break_in' => date(
                'h:i A',
                strtotime($currentTime)
            )
        ]);

        exit;
    }

    if ($action === 'break_out') {

        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        $row = $attendance->getAttendance(
            $employee_id,
            $today
        );

        if (!$row || empty($row['break_in'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You have not started your break.'
            ]);
            exit;
        }

        if (!empty($row['break_out'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Break has already ended.'
            ]);
            exit;
        }

        if (!empty($row['time_out'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You have already timed out.'
            ]);
            exit;
        }

        $success = $attendance->updateBreakOut(
            $employee_id,
            $today,
            $currentTime
        );

        if (!$success) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to end break.'
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'break_out' => date(
                'h:i A',
                strtotime($currentTime)
            )
        ]);

        exit;
    }

    if ($action === 'time_out') {

        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        $row = $attendance->getAttendance(
            $employee_id,
            $today
        );

        if (!$row || empty($row['time_in'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You need to time in first.'
            ]);
            exit;
        }

        if (!empty($row['time_out'])) {
            echo json_encode([
                'success' => false,
                'message' => 'You have already timed out.'
            ]);
            exit;
        }

        if (
            !empty($row['break_in']) &&
            empty($row['break_out'])
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'You need to end your break first.'
            ]);
            exit;
        }

        $timeIn = strtotime($row['time_in']);
        $timeOut = strtotime($currentTime);

        $workedSeconds = $timeOut - $timeIn;

        $breakSeconds = 0;

        if (
            !empty($row['break_in']) &&
            !empty($row['break_out'])
        ) {
            $breakIn = strtotime($row['break_in']);
            $breakOut = strtotime($row['break_out']);

            $breakSeconds = $breakOut - $breakIn;

            if ($breakSeconds < 0) {
                $breakSeconds = 0;
            }
        }

        $totalSeconds = $workedSeconds - $breakSeconds;

        if ($totalSeconds < 0) {
            $totalSeconds = 0;
        }

        $total_hours = round(
            $totalSeconds / 3600,
            2
        );

        $success = $attendance->updateTimeOut(
            $employee_id,
            $today,
            $currentTime
        );

        if (!$success) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save time out.'
            ]);
            exit;
        }

        $updatedRow = $attendance->getAttendance(
            $employee_id,
            $today
        );

        if (!$updatedRow) {
            echo json_encode([
                'success' => false,
                'message' => 'Attendance was saved but could not be retrieved.'
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'date' => $updatedRow['date'],
            'time_in' => !empty($updatedRow['time_in'])
                ? date(
                    'h:i A',
                    strtotime($updatedRow['time_in'])
                )
                : '---',
            'time_out' => !empty($updatedRow['time_out'])
                ? date(
                    'h:i A',
                    strtotime($updatedRow['time_out'])
                )
                : '---',
            'break_hours' => number_format(
                (float) $updatedRow['break_hours'],
                2
            ),
            'total_hours' => number_format(
                (float) $updatedRow['total_hours'],
                2
            ),
            'status' => $updatedRow['status']
        ]);

        exit;
    }

    echo json_encode([
        'success' => false,
        'message' => 'Invalid attendance action.'
    ]);

    exit;
}

$today = date('Y-m-d');

$todayAttendance = $attendance->getTodayAttendance(
    $employee_id,
    $today
);

$todayTimeIn = $todayAttendance['time_in'] ?? '';
$todayTimeOut = $todayAttendance['time_out'] ?? '';
$todayBreakIn = $todayAttendance['break_in'] ?? '';
$todayBreakOut = $todayAttendance['break_out'] ?? '';
$todayStatus = $todayAttendance['status'] ?? '';

$todayAttendanceJS = [
    'timeIn' => $todayTimeIn,
    'timeOut' => $todayTimeOut,
    'breakIn' => $todayBreakIn,
    'breakOut' => $todayBreakOut,
    'status' => $todayStatus
];

$limit = 15;

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

$totalRows = $attendance->getTotalRows(
    $employee_id
);

$totalPages = max(
    1,
    (int) ceil($totalRows / $limit)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

$result = $attendance->getAttendanceRecords(
    $employee_id,
    $limit,
    $offset
);

$attendanceRecords = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $attendanceRecords[] = $row;
    }
}
