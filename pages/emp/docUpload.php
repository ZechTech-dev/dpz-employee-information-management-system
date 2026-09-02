<?php

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

sesh();

require_once __DIR__ . '/../../process/emp/docUploadProcess.php';
require_once __DIR__ . '/../../components/sideBar.php';
require_once __DIR__ . '/../../components/header.php';

$selectedCategory = $_GET['category'] ?? 'all';
$firstName = $_SESSION['first_name'] ?? 'there';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Upload</title>
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/sideBar.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/emp/docUpload.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/global.css">
    <link rel="stylesheet" href="/dpz-eims/assets/css/components/header.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>
    <main class="content">

        <div class="doc-wrapper">

            <div class="greeting-card">
                <div class="greeting-text">
                    <h1>Good day, <?= htmlspecialchars($firstName) ?>!</h1>
                    <p>Manage and keep track of your important documents.</p>
                </div>
                <button type="button" id="uploadBtn">
                    <i class="bi bi-plus-circle-fill"></i>
                    Upload New Document
                </button>
            </div>



            <div class="docreq-body">

                <div class="left-body">
                    <div class="categories-header">Document Categories</div>

                    <div class="categories">
                        <div class="cat-item <?= $selectedCategory === 'all' ? 'active' : '' ?>" onclick="goToDocumentCategory('all')">
                            <span>All Documents</span>
                            <span class="count"><?= $categoryCounts['all'] ?? 0 ?></span>
                        </div>

                        <div class="cat-item <?= $selectedCategory === '2' ? 'active' : '' ?>" onclick="goToDocumentCategory('2')">
                            <span>Personal Documents</span>
                            <span class="count"><?= $categoryCounts[2] ?? 0 ?></span>
                        </div>

                        <div class="cat-item <?= $selectedCategory === '1' ? 'active' : '' ?>" onclick="goToDocumentCategory('1')">
                            <span>Employment Documents</span>
                            <span class="count"><?= $categoryCounts[1] ?? 0 ?></span>
                        </div>

                        <div class="cat-item <?= $selectedCategory === '3' ? 'active' : '' ?>" onclick="goToDocumentCategory('3')">
                            <span>Training and Certificate</span>
                            <span class="count"><?= $categoryCounts[3] ?? 0 ?></span>
                        </div>
                    </div>

                </div>

                <div class="stats">
                    <div class="div-total total-all">
                        <div class="cover-total"><i class="bi bi-files"></i></div>
                        <span>
                            <span>Total Documents</span>
                            <h6><?= $documentTotal ?></h6>
                            <span>All your uploaded files</span>
                        </span>
                    </div>

                    <div class="div-total total-personal">
                        <div class="cover-total"><i class="bi bi-person-vcard"></i></div>
                        <span>
                            <span>Personal Documents</span>
                            <h6><?= $categoryCounts[2] ?? 0 ?></h6>
                            <span>Files in this category</span>
                        </span>
                    </div>

                    <div class="div-total total-employment">
                        <div class="cover-total"><i class="bi bi-briefcase"></i></div>
                        <span>
                            <span>Employment Documents</span>
                            <h6><?= $categoryCounts[1] ?? 0 ?></h6>
                            <span>Files in this category</span>
                        </span>
                    </div>

                    <div class="div-total total-training">
                        <div class="cover-total"><i class="bi bi-award"></i></div>
                        <span>
                            <span>Training and Certificate</span>
                            <h6><?= $categoryCounts[3] ?? 0 ?></h6>
                            <span>Files in this category</span>
                        </span>
                    </div>


                </div>

                <section class="document-table-container">

                    <div class="table-title">Your Uploaded Documents</div>

                    <table>
                        <thead>
                            <tr>
                                <th>Document Name</th>
                                <th>Category</th>
                                <th>Date Uploaded</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="documentTableBody">
                            <?php if (!empty($documents)): ?>
                                <?php foreach ($documents as $document): ?>
                                    <tr class="document-row">
                                        <td class="document-name">
                                            <i class="bi bi-file-earmark-text"></i>
                                            <span><?= htmlspecialchars($document['document_name']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($document['document_type_name']) ?></td>
                                        <td><?= date("F j, Y", strtotime($document['uploaded_at'])) ?></td>
                                        <td class="actions">
                                            <a href="/dpz-eims/process/emp/viewDocument.php?id=<?= (int)$document['document_id'] ?>" target="_blank" title="View document">
                                                <i class="bi bi-eye-fill"></i>
                                            </a>
                                            <a href="/dpz-eims/process/emp/downloadDocument.php?id=<?= (int)$document['document_id'] ?>" title="Download document">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="no-documents">No documents uploaded yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="document-pagination">
                        <span class="pagination-info">
                            <?php if ($totalRows > 0): ?>
                                <?= (($page - 1) * $limit) + 1 ?> - <?= min($page * $limit, $totalRows) ?>
                            <?php else: ?>
                                0
                            <?php endif; ?>
                            of <?= $totalRows ?>
                        </span>

                        <div class="pagination-controls">
                            <button type="button" <?= $page <= 1 ? 'class="disabled" disabled' : '' ?> onclick="goToDocumentPage(<?= $page - 1 ?>)">
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <button type="button" class="<?= $i == $page ? 'active' : '' ?>" onclick="goToDocumentPage(<?= $i ?>)">
                                    <?= $i ?>
                                </button>
                            <?php endfor; ?>

                            <button type="button" <?= $page >= $totalPages ? 'class="disabled" disabled' : '' ?> onclick="goToDocumentPage(<?= $page + 1 ?>)">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                </section>

            </div>

            <div class="doc-banner">
                <p class="doc-banner-text">Keep your documents safe, accessible, and organized in one place.</p>
                <div class="doc-banner-features">
                    <div class="banner-feature">
                        <div class="banner-icon"><i class="bi bi-shield-check"></i></div>
                        <div>
                            <strong>Secure Storage</strong>
                            <span>Your files are stored safely</span>
                        </div>
                    </div>
                    <div class="banner-feature">
                        <div class="banner-icon"><i class="bi bi-clock-history"></i></div>
                        <div>
                            <strong>Easy Access</strong>
                            <span>View and download anytime</span>
                        </div>
                    </div>
                    <div class="banner-feature">
                        <div class="banner-icon"><i class="bi bi-folder2-open"></i></div>
                        <div>
                            <strong>Organized</strong>
                            <span>Categorized for quick finding</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="upload-modal" id="uploadModal">
            <div class="upload-box">
                <div class="upload-header">
                    <h2>Upload New Document</h2>
                    <button type="button" id="closeUpload">&times;</button>
                </div>

                <div class="upload-content">
                    <div class="upload-left">
                        <form id="uploadForm" action="/dpz-eims/process/emp/docUploadProcess.php" method="POST" enctype="multipart/form-data">
                            <label for="documentType">Document Category</label>
                            <select name="document_type_id" id="documentType" required>
                                <option value="">Select Category</option>
                                <?php while ($type = $documentTypes->fetch_assoc()): ?>
                                    <option value="<?= (int)$type['document_type_id'] ?>"><?= htmlspecialchars($type['document_type_name']) ?></option>
                                <?php endwhile; ?>
                            </select>

                            <label for="documentFile">Select Document</label>
                            <input type="file" name="document" id="documentFile" accept=".png,.jpg,.jpeg,.pdf" required>
                            <p id="fileName">No file selected</p>
                            <small>Allowed files: PNG, JPG, JPEG, PDF</small>

                            <div class="upload-buttons">
                                <button type="button" id="cancelUpload">Cancel</button>
                                <button type="submit">Upload Document</button>
                            </div>
                        </form>
                    </div>

                    <div class="upload-right">
                        <div class="preview-header">
                            <i class="bi bi-eye-fill"></i>
                            <span>Document Preview</span>
                        </div>
                        <div class="file-preview" id="filePreview">
                            <div class="no-preview">
                                <i class="bi bi-eye-fill"></i>
                                <p>No document selected</p>
                                <span>Select a PDF or image to preview it here.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script src="/dpz-eims/assets/js/emp/docUploads.js"></script>
</body>

</html>