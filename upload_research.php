<?php
session_start();
include 'db.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: login.php");
    exit();
}

// Check if there's an active submission period
$query = "SELECT * FROM announcements WHERE deadline > NOW() ORDER BY deadline ASC LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->execute();
$activeAnnouncement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activeAnnouncement) {
    $_SESSION['error'] = "The submission period has ended. Please wait for the next submission period.";
    header("Location: student_dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $title = trim($_POST['title']);
    $year = $_POST['year'];
    $abstract = trim($_POST['abstract']);
    $members = trim($_POST['members']);
    $strand = $_POST['strand'];
    $status = 0; // Pending

    // Validate required fields
    if (empty($title) || empty($abstract) || empty($members)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: student_dashboard.php");
        exit();
    }

    // --- Handle PDF Document Upload ---
    $document = '';
    if (!empty($_FILES['document']['name'])) {
        $docName = $_FILES['document']['name'];
        $docTmp = $_FILES['document']['tmp_name'];
        $docSize = $_FILES['document']['size'];
        $docExt = strtolower(pathinfo($docName, PATHINFO_EXTENSION));
        $allowedDocs = ['pdf'];

        if (!in_array($docExt, $allowedDocs)) {
            $_SESSION['error'] = "Invalid document type. Only PDF files are allowed.";
            header("Location: student_dashboard.php");
            exit();
        }

        if ($docSize > 10 * 1024 * 1024) { // 10MB limit
            $_SESSION['error'] = "Document too large. Maximum 10MB allowed.";
            header("Location: student_dashboard.php");
            exit();
        }

        $document = 'uploads/research_documents/' . uniqid('doc_') . '.' . $docExt;
        // Ensure directory exists
        if (!is_dir('uploads/research_documents')) { mkdir('uploads/research_documents', 0777, true); }
        if (!move_uploaded_file($docTmp, $document)) {
            $_SESSION['error'] = "Failed to upload document.";
            header("Location: student_dashboard.php");
            exit();
        }
    } else {
        $_SESSION['error'] = "Research document (PDF) is required.";
        header("Location: student_dashboard.php");
        exit();
    }

    // --- Handle Image Upload (Optional) ---
    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $imageName = $_FILES['image']['name'];
        $imageTmp = $_FILES['image']['tmp_name'];
        $imageSize = $_FILES['image']['size'];
        $imageExt = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
        $allowedImages = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($imageExt, $allowedImages)) {
            $_SESSION['error'] = "Invalid image format. Only JPG, PNG, GIF allowed.";
            header("Location: student_dashboard.php");
            exit();
        }

        if ($imageSize > 5 * 1024 * 1024) { // 5MB limit
            $_SESSION['error'] = "Image too large. Maximum 5MB allowed.";
            header("Location: student_dashboard.php");
            exit();
        }

        $image = 'uploads/research_images/' . uniqid('img_') . '.' . $imageExt;
        // Ensure directory exists
        if (!is_dir('uploads/research_images')) { mkdir('uploads/research_images', 0777, true); }
        if (!move_uploaded_file($imageTmp, $image)) {
            $_SESSION['error'] = "Failed to upload image.";
            header("Location: student_dashboard.php");
            exit();
        }
    }

    // --- Insert into Database ---
    try {
        $stmt = $conn->prepare("INSERT INTO research_submission 
            (student_id, title, year, abstract, members, strand, document, image, status, submission_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$student_id, $title, $year, $abstract, $members, $strand, $document, $image, $status]);

        $_SESSION['success'] = "Research submitted successfully! Awaiting approval.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Upload failed: " . $e->getMessage();
    }

    header("Location: student_dashboard.php");
    exit();

} else {
    // Invalid request method
    http_response_code(405);
    echo "Method not allowed.";
    exit();
}
?>