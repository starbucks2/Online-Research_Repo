<?php
session_start();
include 'db.php';

if (isset($_GET['id'])) {
    try {
        // Get the research document information
        $stmt = $conn->prepare("SELECT document, title FROM research_submission WHERE id = ? AND status = 1");
        $stmt->execute([$_GET['id']]);
        $research = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($research) {
            $filepath = 'uploads/' . $research['document'];
            
            if (file_exists($filepath)) {
                // Set headers for PDF download
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . basename($research['title']) . '.pdf"');
                header('Content-Length: ' . filesize($filepath));
                header('Cache-Control: no-cache, no-store, must-revalidate');
                header('Pragma: no-cache');
                header('Expires: 0');
                
                // Output the file
                readfile($filepath);
                exit;
            }
        }
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}

// If something goes wrong, redirect back to repository
header("Location: repositories.php");
exit;
?>