<?php

require_once __DIR__ . '/../../config/session.php';
sesh();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../process/emp/attendanceProcess.php';
require_once __DIR__ . '/../../components/sideBar.php';
require_once __DIR__ . '/../../components/header.php';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance</title>
    <link rel="icon" type="image/png" href="/dpz-eims/assets/src/logoF.png?v=2">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/sidebar.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/header.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/global.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/footer.css">

    <link rel="stylesheet" href="/dpz-eims/assets/css/emp/attendance.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/sideBar.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>

<body>
    <main class="content">

        <div class="attendance-wrapper">
            <div class="attendance-top">
                <div class="today-info">
                    <span>Today</span>
                    <strong id="currentDate"></strong>
                </div>
                <div class="current-time">
                    <span>Current Time</span>
                    <strong id="currentTime"></strong>
                </div>
            </div>

            <div class="attendance-panel">
                <div class="panel-header">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Today's Activity
                </div>

                <div class="attendance-actions">
                    <div class="attendance-box <?= !empty($todayTimeIn) ? 'is-done' : '' ?>">
                        <span class="step-index">1</span>
                        <div class="attendance-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                        <span>Time In</span>
                        <strong id="timeInDisplay">
                            <?= !empty($todayTimeIn) ? date("h:i A", strtotime($todayTimeIn)) : 'Not timed in' ?>
                        </strong>
                        <button id="timeInBtn" <?= !empty($todayTimeIn) ? 'disabled' : '' ?>>
                            <?= !empty($todayTimeIn) ? 'Timed In' : 'Time In' ?>
                        </button>
                    </div>

                    <div class="attendance-box <?= !empty($todayBreakIn) ? 'is-done' : '' ?>">
                        <span class="step-index">2</span>
                        <div class="attendance-icon"><i class="bi bi-pause-circle"></i></div>
                        <span>Break In</span>
                        <strong id="breakInDisplay">
                            <?= !empty($todayBreakIn) ? date("h:i A", strtotime($todayBreakIn)) : 'No break' ?>
                        </strong>
                        <button id="breakInBtn" <?= empty($todayTimeIn) || !empty($todayTimeOut) || !empty($todayBreakIn) ? 'disabled' : '' ?>>
                            <?= !empty($todayBreakIn) ? 'On Break' : 'Break In' ?>
                        </button>
                    </div>

                    <div class="attendance-box <?= !empty($todayBreakOut) ? 'is-done' : '' ?>">
                        <span class="step-index">3</span>
                        <div class="attendance-icon"><i class="bi bi-play-circle"></i></div>
                        <span>Break Out</span>
                        <strong id="breakOutDisplay">
                            <?= !empty($todayBreakOut) ? date("h:i A", strtotime($todayBreakOut)) : 'No break' ?>
                        </strong>
                        <button id="breakOutBtn" <?= empty($todayBreakIn) || !empty($todayBreakOut) || !empty($todayTimeOut) ? 'disabled' : '' ?>>
                            <?= !empty($todayBreakOut) ? 'Break Ended' : 'Break Out' ?>
                        </button>
                    </div>

                    <div class="attendance-box <?= !empty($todayTimeOut) ? 'is-done' : '' ?>">
                        <span class="step-index">4</span>
                        <div class="attendance-icon"><i class="bi bi-box-arrow-right"></i></div>
                        <span>Time Out</span>
                        <strong id="timeOutDisplay">
                            <?= !empty($todayTimeOut) ? date("h:i A", strtotime($todayTimeOut)) : 'Not timed out' ?>
                        </strong>
                        <button id="timeOutBtn" <?= empty($todayTimeIn) || !empty($todayTimeOut) || (!empty($todayBreakIn) && empty($todayBreakOut)) ? 'disabled' : '' ?>>
                            <?= !empty($todayTimeOut) ? 'Timed Out' : 'Time Out' ?>
                        </button>
                    </div>
                </div>
            </div>

            <table class="attendance-records">
                <thead>
                    <tr>
                        <th colspan="7" class="table-title">My Attendance Record</th>
                    </tr>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Break</th>
                        <th>Total Hours</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="attendanceTableBody">
                    <?php if (empty($attendanceRecords)): ?>
                        <tr>
                            <td colspan="7" class="no-records">No attendance records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceRecords as $row): ?>
                            <tr>
                                <td><?= date("F j, Y", strtotime($row['date'])) ?></td>
                                <td><?= date("l", strtotime($row['date'])) ?></td>
                                <td><?= !empty($row['time_in']) ? date("h:i A", strtotime($row['time_in'])) : '---' ?></td>
                                <td><?= !empty($row['time_out']) ? date("h:i A", strtotime($row['time_out'])) : '---' ?></td>
                                <td><?= $row['break_hours'] !== null ? $row['break_hours'] : '---' ?></td>
                                <td><?= $row['total_hours'] !== null ? $row['total_hours'] : '---' ?></td>
                                <td>
                                    <?php if ($row['status'] === 'Present'): ?>
                                        <span class="status present">Present</span>
                                    <?php elseif ($row['status'] === 'Late'): ?>
                                        <span class="status late">Late</span>
                                    <?php elseif ($row['status'] === 'Absent'): ?>
                                        <span class="status absent">Absent</span>
                                    <?php elseif ($row['status'] === 'Day Off'): ?>
                                        <span class="status day-off">Day Off</span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($row['status']) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php require_once __DIR__ . '/../../components/footer.php'; ?>


    <script>
        const todayAttendance = <?= json_encode($todayAttendanceJS) ?>;
    </script>
    <script src="/dpz-eims/assets/js/emp/attendance.js"></script>
</body>

</html>