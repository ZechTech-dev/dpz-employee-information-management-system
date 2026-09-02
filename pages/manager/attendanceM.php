<?php

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

sesh();

require_once __DIR__ . '/../../process/manager/attendanceMProcess.php';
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

        </table>

        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($page > 1): ?>

                    <a href="?page=<?= $page - 1 ?>" class="pagination-btn">
                        <i class="bi bi-chevron-left"></i>
                    </a>

                <?php else: ?>

                    <span class="pagination-btn disabled">
                        <i class="bi bi-chevron-left"></i>
                    </span>

                <?php endif; ?>


                <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                    <a
                        href="?page=<?= $i ?>"
                        class="pagination-number <?= $i == $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>

                <?php endfor; ?>


                <?php if ($page < $totalPages): ?>

                    <a href="?page=<?= $page + 1 ?>" class="pagination-btn">
                        <i class="bi bi-chevron-right"></i>
                    </a>

                <?php else: ?>

                    <span class="pagination-btn disabled">
                        <i class="bi bi-chevron-right"></i>
                    </span>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </main>

    <script src="/dpz-eims/assets/js/manager/attendanceM.js"></script>

</body>

</html>