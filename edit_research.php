<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Check for the research ID in the URL
$submission_id = $_GET['id'] ?? null;
if (!$submission_id) {
    $_SESSION['error'] = "Invalid request: No research ID provided.";
    header("Location: student_dashboard.php#submissions");
    exit();
}

$student_id = $_SESSION['student_id'];

// --- HANDLE THE FORM SUBMISSION (UPDATE LOGIC) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Security check: Make sure the research being edited belongs to the logged-in student
    $stmt = $conn->prepare("SELECT image, document FROM research_submission WHERE id = ? AND student_id = ?");
    $stmt->execute([$submission_id, $student_id]);
    $current_submission = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current_submission) {
        $_SESSION['error'] = "You do not have permission to edit this research.";
        header("Location: student_dashboard.php#submissions");
        exit();
    }

    // Get text data from form
    $title = $_POST['title'];
    $year = $_POST['year'];
    $abstract = $_POST['abstract'];
    $members = $_POST['members'];

    // Initialize arrays for building the dynamic SQL query
    $sql_parts = [
        "title = ?",
        "year = ?",
        "abstract = ?",
        "members = ?"
    ];
    $params = [$title, $year, $abstract, $members];
    
    // --- Handle Image Upload ---
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $image_dir = "images/";
        $image_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $new_image_name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $image_ext;
        $image_target_file = $image_dir . $new_image_name;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $image_target_file)) {
            $sql_parts[] = "image = ?";
            $params[] = $new_image_name;
            // Delete old image if it exists
            if (!empty($current_submission['image']) && file_exists($image_dir . $current_submission['image'])) {
                unlink($image_dir . $current_submission['image']);
            }
        } else {
            $_SESSION['error'] = "Failed to upload new image.";
            header("Location: edit_research.php?id=" . $submission_id);
            exit();
        }
    }

    // --- Handle Document Upload ---
    if (isset($_FILES['document']) && $_FILES['document']['error'] == UPLOAD_ERR_OK) {
        $doc_dir = "uploads/";
        $doc_ext = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
        $new_doc_name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $doc_ext;
        $doc_target_file = $doc_dir . $new_doc_name;

        if (move_uploaded_file($_FILES['document']['tmp_name'], $doc_target_file)) {
            $sql_parts[] = "document = ?";
            $params[] = $doc_target_file; // Store the full path
            // Delete old document if it exists
            if (!empty($current_submission['document']) && file_exists($current_submission['document'])) {
                unlink($current_submission['document']);
            }
        } else {
            $_SESSION['error'] = "Failed to upload new document.";
            header("Location: edit_research.php?id=" . $submission_id);
            exit();
        }
    }

    // Build and execute the final UPDATE statement
    try {
        $sql = "UPDATE research_submission SET " . implode(", ", $sql_parts) . " WHERE id = ? AND student_id = ?";
        $params[] = $submission_id;
        $params[] = $student_id;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        $_SESSION['success'] = "Research project updated successfully!";
        header("Location: student_dashboard.php#submissions");
        exit();

    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating research: " . $e->getMessage();
        header("Location: edit_research.php?id=" . $submission_id);
        exit();
    }
}

// --- FETCH EXISTING DATA TO DISPLAY IN THE FORM ---
try {
    $stmt = $conn->prepare("SELECT * FROM research_submission WHERE id = ? AND student_id = ?");
    $stmt->execute([$submission_id, $student_id]);
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$submission) {
        $_SESSION['error'] = "Research not found or you do not have permission to view it.";
        header("Location: student_dashboard.php#submissions");
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: student_dashboard.php#submissions");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Research</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
    @keyframes fade-in {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in { animation: fade-in 0.6s ease-out; }
    </style>
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-3xl bg-white shadow-xl p-6 sm:p-8 rounded-xl border border-gray-200 animate-fade-in">
        <h2 class="text-2xl sm:text-3xl font-bold text-center text-gray-800 mb-6 flex items-center justify-center">
            <i class="fas fa-edit mr-3 text-blue-600"></i> Edit Research Submission
        </h2>

        <!-- Add enctype for file uploads -->
        <form action="edit_research.php?id=<?= htmlspecialchars($submission_id) ?>" method="POST" enctype="multipart/form-data" class="space-y-5">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Project Title</label>
                <input type="text" name="title" value="<?= htmlspecialchars($submission['title']) ?>" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500" required>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                <select name="year" class="w-full border border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <?php for ($i = date("Y"); $i >= 2000; $i--): ?>
                        <option value="<?= $i ?>" <?= ($submission['year'] == $i) ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Abstract</label>
                <textarea name="abstract" class="w-full border border-gray-300 p-2 rounded-lg" rows="4" required><?= htmlspecialchars($submission['abstract']) ?></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Project Members</label>
                <textarea name="members" class="w-full border border-gray-300 p-2 rounded-lg" rows="3" required><?= htmlspecialchars($submission['members']) ?></textarea>
            </div>

            <!-- File Uploads Enabled -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Project Image/Banner</label>
                <input type="file" name="image" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <p class="text-xs text-gray-500 mt-1">Leave blank to keep the current image.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Project Document (PDF)</label>
                <input type="file" name="document" accept=".pdf" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <p class="text-xs text-gray-500 mt-1">Leave blank to keep the current document.</p>
            </div>
            
            <div class="flex justify-end space-x-4 pt-4 border-t mt-4">
                <a href="student_dashboard.php#submissions" class="px-6 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center">
                    <i class="fas fa-save mr-2"></i>
                    Update Changes
                </button>
            </div>
        </form>
    </div>
</body>
</html>
