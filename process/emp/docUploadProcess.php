<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

$employee_id = $_SESSION['employee_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $type = (int) $_POST['document_type_id'];
    $file = $_FILES['document'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Upload failed.";
        header("Location: /dpz-eims/pages/emp/docUpload.php");
        exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        $_SESSION['error'] = "File is too large. Maximum is 5MB.";
        header("Location: /dpz-eims/pages/emp/docUpload.php");
        exit;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowed)) {
        $_SESSION['error'] = "Only JPG, PNG and PDF files are allowed.";
        header("Location: /dpz-eims/pages/emp/docUpload.php");
        exit;
    }

    $folder = __DIR__ . '/../../uploads/documents/';

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $filename = uniqid('doc_') . '.' . $extension;

    if (!move_uploaded_file(
        $file['tmp_name'],
        $folder . $filename
    )) {
        $_SESSION['error'] = "Could not upload file.";
        header("Location: /dpz-eims/pages/emp/docUpload.php");
        exit;
    }

    $path = 'uploads/documents/' . $filename;
    $name = $file['name'];

    $stmt = $connected->prepare("
        INSERT INTO documents
        (employee_id, document_type_id, document_name, file_path)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "siss",
        $employee_id,
        $type,
        $name,
        $path
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Document uploaded successfully.";
    } else {
        unlink($folder . $filename);
        $_SESSION['error'] = "Could not save document.";
    }

    $stmt->close();

    header("Location: /dpz-eims/pages/emp/docUpload.php");
    exit;
}

$limit = 10;

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

$category = $_GET['category'] ?? 'all';

if (!in_array($category, ['all', '1', '2', '3'])) {
    $category = 'all';
}

if ($category === 'all') {

    $countStmt = $connected->prepare("
        SELECT COUNT(*) AS total
        FROM documents
        WHERE employee_id = ?
    ");

    $countStmt->bind_param("s", $employee_id);
} else {

    $categoryId = (int) $category;

    $countStmt = $connected->prepare("
        SELECT COUNT(*) AS total
        FROM documents
        WHERE employee_id = ?
        AND document_type_id = ?
    ");

    $countStmt->bind_param(
        "si",
        $employee_id,
        $categoryId
    );
}

$countStmt->execute();

$countResult = $countStmt->get_result();
$countRow = $countResult->fetch_assoc();

$totalRows = (int) $countRow['total'];

$countStmt->close();

$totalPages = max(
    1,
    (int) ceil($totalRows / $limit)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

if ($category === 'all') {

    $stmt = $connected->prepare("
        SELECT
            d.document_id,
            d.document_name,
            d.file_path,
            d.uploaded_at,
            dt.document_type_name

        FROM documents d

        JOIN document_types dt
            ON d.document_type_id = dt.document_type_id

        WHERE d.employee_id = ?

        ORDER BY d.uploaded_at DESC

        LIMIT ? OFFSET ?
    ");

    $stmt->bind_param(
        "sii",
        $employee_id,
        $limit,
        $offset
    );
} else {

    $categoryId = (int) $category;

    $stmt = $connected->prepare("
        SELECT
            d.document_id,
            d.document_name,
            d.file_path,
            d.uploaded_at,
            dt.document_type_name

        FROM documents d

        JOIN document_types dt
            ON d.document_type_id = dt.document_type_id

        WHERE d.employee_id = ?
        AND d.document_type_id = ?

        ORDER BY d.uploaded_at DESC

        LIMIT ? OFFSET ?
    ");

    $stmt->bind_param(
        "siii",
        $employee_id,
        $categoryId,
        $limit,
        $offset
    );
}

$stmt->execute();

$result = $stmt->get_result();

$documents = [];

while ($row = $result->fetch_assoc()) {
    $documents[] = $row;
}

$stmt->close();

$documentTotal = $totalRows;

$countStmt = $connected->prepare("
    SELECT
        document_type_id,
        COUNT(*) AS total

    FROM documents

    WHERE employee_id = ?

    GROUP BY document_type_id
");

$countStmt->bind_param(
    "s",
    $employee_id
);

$countStmt->execute();

$countResult = $countStmt->get_result();

$categoryCounts = [];

while ($row = $countResult->fetch_assoc()) {
    $categoryCounts[$row['document_type_id']] = $row['total'];
}

$countStmt->close();

$categoryCounts['all'] = array_sum($categoryCounts);

$typeStmt = $connected->query("
    SELECT
        document_type_id,
        document_type_name

    FROM document_types

    ORDER BY document_type_id
");

$documentTypes = $typeStmt;
