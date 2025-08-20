<?php
session_start();
include 'db.php'; // Database connection

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    $_SESSION['error'] = "You must log in first!";
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch research submissions uploaded by the logged-in student
try {
    $stmt = $conn->prepare("SELECT * FROM research_submission WHERE student_id = ? ORDER BY created_at DESC");
    $stmt->execute([$student_id]);
    $researchPapers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Failed to fetch research: " . $e->getMessage();
    $researchPapers = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Research Submissions | BNHS Research Repository</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom styles -->
    <style>
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-approved {
            background-color: #dcfce7;
            color: #166534;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col font-sans">
    <!-- Header -->
    <header class="bg-blue-700 text-white p-4 shadow-md">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">My Research Submissions</h1>
            <a href="student_dashboard.php" class="bg-blue-600 hover:bg-blue-800 px-4 py-2 rounded-lg transition-colors duration-200 flex items-center">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Dashboard
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8">
        <div class="max-w-6xl mx-auto bg-white rounded-xl shadow-lg p-6 card-hover transition-all duration-300">
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-3"></i>
                        <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle mr-3"></i>
                        <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Page Title -->
            <div class="flex items-center mb-6">
                <i class="fas fa-book-open text-2xl text-blue-700 mr-3"></i>
                <h2 class="text-2xl font-bold text-gray-800">My Research Submissions</h2>
            </div>

            <!-- Research Table -->
            <?php if (count($researchPapers) > 0): ?>
                <div class="overflow-x-auto mb-6">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b-2 border-gray-200">
                                <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Title</th>
                                <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Year</th>
                                <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Strand</th>
                                <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Status</th>
                                <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($researchPapers as $research): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors duration-150">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-800"><?php echo htmlspecialchars($research['title']); ?></td>
                                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($research['year']); ?></td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <?php echo htmlspecialchars($research['strand'] ?? 'Unknown'); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="status-badge <?php echo $research['status'] == 1 ? 'status-approved' : 'status-pending'; ?>">
                                            <?php echo $research['status'] == 1 ? 'Approved' : 'Pending'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center space-x-3">
                                            <a href="uploads/<?php echo htmlspecialchars($research['document']); ?>" 
                                               class="text-blue-600 hover:text-blue-800 transition-colors duration-200 flex items-center" 
                                               target="_blank">
                                                <i class="fas fa-file-pdf mr-1"></i>
                                                View
                                            </a>
                                            
                                            <?php if ($research['status'] == 0): ?>
                                                <a href="edit_research.php?id=<?php echo $research['id']; ?>" 
                                                   class="text-yellow-600 hover:text-yellow-800 transition-colors duration-200 flex items-center">
                                                    <i class="fas fa-edit mr-1"></i>
                                                    Edit
                                                </a>
                                                <a href="delete_research.php?id=<?php echo $research['id']; ?>" 
                                                   class="text-red-600 hover:text-red-800 transition-colors duration-200 flex items-center"
                                                   onclick="return confirm('Are you sure you want to delete this research? This action cannot be undone.');">
                                                    <i class="fas fa-trash-alt mr-1"></i>
                                                    Delete
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">[Approved]</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-folder-open text-3xl text-gray-400"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">No research submissions yet</h3>
                    <p class="text-gray-600 mb-6">You haven't uploaded any research papers. Get started by uploading your first research.</p>
                </div>
            <?php endif; ?>

            <!-- Upload New Research Button -->
            <div class="flex justify-center mt-6 pt-6 border-t border-gray-200">
                <a href="student_dashboard.php#upload-research" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition-colors duration-200 flex items-center font-medium">
                    <i class="fas fa-upload mr-2"></i>
                    Upload New Research
                </a>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white p-4 text-center">
        <p>&copy; <?php echo date('Y'); ?> Becuran National High School Research Repository. All rights reserved.</p>
    </footer>
</body>
</html>