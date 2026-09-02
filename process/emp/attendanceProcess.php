<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

date_default_timezone_set('Asia/Manila');

sesh();

$employee_id = $_SESSION['employee_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    if (empty($employee_id)) {

        echo json_encode([
            "success" => false,
            "message" => "Employee session not found."
        ]);

        exit;
    }


    if ($action === 'time_in') {

        $today = date("Y-m-d");
        $currentTime = date("H:i:s");

        if ($currentTime < "07:00:00") {

            echo json_encode([
                "success" => false,
                "message" => "Time in starts at 7:00 AM."
            ]);

            exit;
        }


        $stmt = $connected->prepare("
            SELECT *
            FROM attendance
            WHERE employee_id = ? AND date = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "ss",
            $employee_id,
            $today
        );

        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();


        if ($row && !empty($row['time_in'])) {

            echo json_encode([
                "success" => false,
                "message" => "You have already timed in."
            ]);

            exit;
        }


        $status = "Present";
        $late_minutes = 0;

        $scheduledTime = strtotime($today . " 08:00:00");
        $actualTime = strtotime($today . " " . $currentTime);


        if ($actualTime > $scheduledTime) {

            $late_minutes = (int) floor(
                ($actualTime - $scheduledTime) / 60
            );

            $status = "Late";
        }


        if ($row) {

            $stmt = $connected->prepare("
                UPDATE attendance
                SET
                    time_in = ?,
                    status = ?
                WHERE employee_id = ? AND date = ?
            ");

            $stmt->bind_param(
                "ssss",
                $currentTime,
                $status,
                $employee_id,
                $today
            );

            $stmt->execute();
        } else {

            $stmt = $connected->prepare("
                INSERT INTO attendance (
                    employee_id,
                    date,
                    time_in,
                    status
                )
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssss",
                $employee_id,
                $today,
                $currentTime,
                $status
            );

            $stmt->execute();
        }


        echo json_encode([
            "success" => true,
            "time_in" => date(
                "h:i A",
                strtotime($currentTime)
            ),
            "status" => $status,
            "late_minutes" => $late_minutes
        ]);

        exit;
    }


    if ($action === 'break_in') {

        $today = date("Y-m-d");
        $currentTime = date("H:i:s");


        $stmt = $connected->prepare("
            SELECT time_in, time_out, break_in
            FROM attendance
            WHERE employee_id = ? AND date = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "ss",
            $employee_id,
            $today
        );

        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();


        if (!$row || empty($row['time_in'])) {

            echo json_encode([
                "success" => false,
                "message" => "You need to time in first."
            ]);

            exit;
        }


        if (!empty($row['time_out'])) {

            echo json_encode([
                "success" => false,
                "message" => "You have already timed out."
            ]);

            exit;
        }


        if (!empty($row['break_in'])) {

            echo json_encode([
                "success" => false,
                "message" => "Break has already started."
            ]);

            exit;
        }


        $stmt = $connected->prepare("
            UPDATE attendance
            SET break_in = ?
            WHERE employee_id = ? AND date = ?
        ");

        $stmt->bind_param(
            "sss",
            $currentTime,
            $employee_id,
            $today
        );

        $stmt->execute();


        echo json_encode([
            "success" => true,
            "break_in" => date(
                "h:i A",
                strtotime($currentTime)
            )
        ]);

        exit;
    }


    if ($action === 'break_out') {

        $today = date("Y-m-d");
        $currentTime = date("H:i:s");


        $stmt = $connected->prepare("
            SELECT break_in, break_out, time_out
            FROM attendance
            WHERE employee_id = ? AND date = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "ss",
            $employee_id,
            $today
        );

        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();


        if (!$row || empty($row['break_in'])) {

            echo json_encode([
                "success" => false,
                "message" => "You have not started your break."
            ]);

            exit;
        }


        if (!empty($row['break_out'])) {

            echo json_encode([
                "success" => false,
                "message" => "Break has already ended."
            ]);

            exit;
        }


        if (!empty($row['time_out'])) {

            echo json_encode([
                "success" => false,
                "message" => "You have already timed out."
            ]);

            exit;
        }


        $stmt = $connected->prepare("
            UPDATE attendance
            SET break_out = ?
            WHERE employee_id = ? AND date = ?
        ");

        $stmt->bind_param(
            "sss",
            $currentTime,
            $employee_id,
            $today
        );

        $stmt->execute();


        echo json_encode([
            "success" => true,
            "break_out" => date(
                "h:i A",
                strtotime($currentTime)
            )
        ]);

        exit;
    }


    if ($action === 'time_out') {

        $today = date("Y-m-d");
        $currentTime = date("H:i:s");


        $stmt = $connected->prepare("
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

        $stmt->bind_param(
            "ss",
            $employee_id,
            $today
        );

        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();


        if (!$row || empty($row['time_in'])) {

            echo json_encode([
                "success" => false,
                "message" => "You need to time in first."
            ]);

            exit;
        }


        if (!empty($row['time_out'])) {

            echo json_encode([
                "success" => false,
                "message" => "You have already timed out."
            ]);

            exit;
        }


        if (
            !empty($row['break_in']) &&
            empty($row['break_out'])
        ) {

            echo json_encode([
                "success" => false,
                "message" => "You need to end your break first."
            ]);

            exit;
        }


        $stmt = $connected->prepare("
            UPDATE attendance
            SET time_out = ?
            WHERE employee_id = ? AND date = ?
        ");

        $stmt->bind_param(
            "sss",
            $currentTime,
            $employee_id,
            $today
        );

        $stmt->execute();


        $stmt = $connected->prepare("
            SELECT
                date,
                time_in,
                time_out,
                break_hours,
                total_hours,
                status
            FROM attendance
            WHERE employee_id = ? AND date = ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "ss",
            $employee_id,
            $today
        );

        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();


        echo json_encode([
            "success" => true,
            "date" => date(
                "F d, Y",
                strtotime($row['date'])
            ),
            "time_in" => !empty($row['time_in'])
                ? date("h:i A", strtotime($row['time_in']))
                : '---',
            "time_out" => !empty($row['time_out'])
                ? date("h:i A", strtotime($row['time_out']))
                : '---',
            "break_hours" => $row['break_hours'] ?? '0.00',
            "total_hours" => $row['total_hours'] ?? '0.00',
            "status" => $row['status']
        ]);

        exit;
    }


    echo json_encode([
        "success" => false,
        "message" => "Invalid action."
    ]);

    exit;
}


$today = date("Y-m-d");


$stmt = $connected->prepare("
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

$stmt->bind_param(
    "ss",
    $employee_id,
    $today
);

$stmt->execute();

$todayAttendance = $stmt->get_result()->fetch_assoc();


$todayTimeIn = $todayAttendance['time_in'] ?? '';
$todayTimeOut = $todayAttendance['time_out'] ?? '';
$todayBreakIn = $todayAttendance['break_in'] ?? '';
$todayBreakOut = $todayAttendance['break_out'] ?? '';
$todayStatus = $todayAttendance['status'] ?? '';


$todayAttendanceJS = [
    "timeIn" => $todayTimeIn,
    "timeOut" => $todayTimeOut,
    "breakIn" => $todayBreakIn,
    "breakOut" => $todayBreakOut,
    "status" => $todayStatus
];


$limit = 8;

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;


$stmt = $connected->prepare("
    SELECT COUNT(*) AS total
    FROM attendance
    WHERE employee_id = ?
");

$stmt->bind_param(
    "s",
    $employee_id
);

$stmt->execute();

$totalRows = $stmt->get_result()->fetch_assoc()['total'] ?? 0;


$totalPages = max(
    1,
    ceil($totalRows / $limit)
);


if ($page > $totalPages) {
    $page = $totalPages;
}


$offset = ($page - 1) * $limit;


$stmt = $connected->prepare("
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

$stmt->bind_param(
    "sii",
    $employee_id,
    $limit,
    $offset
);

$stmt->execute();

$result = $stmt->get_result();


$attendanceRecords = [];


while ($row = $result->fetch_assoc()) {

    $attendanceRecords[] = $row;
}
