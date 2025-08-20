<?php
session_start();
include 'db.php';

// Only allow admin users
if (!isset($_SESSION['admin_id'])) {
    die("Access denied. Admin login required.");
}

// Validate research ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid document ID.");
}

$research_id = $_GET['id'];

// Fetch the file name from the database (assumes column name is 'uploads')
$stmt = $conn->prepare("SELECT uploads FROM research_submission WHERE id = ?");
$stmt->execute([$student_id]);
$research = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$research) {
    die("Research not found.");
}

$filename = $research['uploads'];
$file_path = __DIR__ . '/uploads/' . basename($filename);

// Verify file exists and is within the uploads directory
$real_base = realpath(__DIR__ . '/uploads');
$real_file = realpath($file_path);

if (!$real_file || strpos($real_file, $real_base) !== 0 || !file_exists($real_file)) {
    die("Invalid or missing file.");
}

// Serve the file to the browser
$mime = mime_content_type($real_file);
header("Content-Type: $mime");
header("Content-Disposition: inline; filename=\"" . basename($real_file) . "\"");
header("Content-Length: " . filesize($real_file));
readfile($real_file);
exit;
?>
