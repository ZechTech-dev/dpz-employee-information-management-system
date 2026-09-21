<?php

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

sesh();

require_once __DIR__ . '/../../process/manager/attendanceMProcess.php';
require_once __DIR__ . '/../../components/Pagination.php';
require_once __DIR__ . '/../../components/sideBar.php';
require_once __DIR__ . '/../../components/header.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attendance Management</title>

    <link rel="stylesheet" href="/dpz-eims/assets/css/components/sideBar.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/header.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/global.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/pagination.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/footer.css">

    <link rel="stylesheet" href="/dpz-eims/assets/css/manager/attendanceM.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body>

    <main class="content">

        <div class="space"></div>
        <div class="space"></div>
        <div class="space"></div>
        <div class="space"></div>

        <div class="list-header">

            <div class="left">

                <div class="cover">
                    <i class="bi bi-calendar2-check-fill"></i>
                </div>

                <div class="cover-info">

                    <h3>Attendance List</h3>

                    <span>
                        View employee attendance records
                    </span>

                </div>

            </div>

            <div class="employee-search">

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    id="attendanceSearch"
                    placeholder="Search employee...">

            </div>

        </div>

        <div class="space"></div>


        <table class="attendance-list">

            <thead>

                <tr class="table-head">

                    <th>Employee ID</th>
                    <th>Employee</th>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Break In</th>
                    <th>Break Out</th>
                    <th>Time Out</th>
                    <th>Total Hours</th>
                    <th>Status</th>

                </tr>

            </thead>

            <tbody>

                <?php
                $pagination = new Pagination(
                    $totalRecords,
                    $page,
                    15,
                    'page'
                );

                ?>
                <?php if ($attendanceResult->num_rows > 0): ?>

                    <?php while ($attendance = $attendanceResult->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($attendance['employee_id']) ?>
                            </td>

                            <td>

                                <div class="employee-info">

                                    <img
                                        src="/dpz-eims/uploads/profile/<?= htmlspecialchars($attendance['profile_picture'] ?: 'default-picture.jpg') ?>"
                                        alt="Profile">

                                    <span>
                                        <?= htmlspecialchars($attendance['employee_name']) ?>
                                    </span>

                                </div>

                            </td>

                            <td>
                                <?= date("F j, Y", strtotime($attendance['date'])) ?>
                            </td>

                            <td>
                                <?= $attendance['time_in'] ? date("h:i A", strtotime($attendance['time_in'])) : '-' ?>
                            </td>

                            <td>
                                <?= $attendance['break_in'] ? date("h:i A", strtotime($attendance['break_in'])) : '-' ?>
                            </td>

                            <td>
                                <?= $attendance['break_out'] ? date("h:i A", strtotime($attendance['break_out'])) : '-' ?>
                            </td>

                            <td>
                                <?= $attendance['time_out'] ? date("h:i A", strtotime($attendance['time_out'])) : '-' ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($attendance['total_hours'] ?? '0.00') ?>
                            </td>

                            <td>

                                <span class="attendance-status <?= strtolower(str_replace(' ', '-', $attendance['status'])) ?>">
                                    <?= htmlspecialchars($attendance['status']) ?>
                                </span>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="9" class="no-attendance">
                            No attendance records found.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

            <tfoot>
                <tr>
                    <td colspan="9">
                        <?= $pagination->render() ?>
                    </td>
                </tr>
            </tfoot>

        </table>


    </main>

    <?php require_once __DIR__ . '/../../components/footer.php'; ?>

    <script src="/dpz-eims/assets/js/manager/attendanceM.js"></script>
    <script src="/dpz-eims/assets/js/pagination.js"></script>

</body>

</html>