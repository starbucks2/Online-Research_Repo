<?php
session_start();
include 'db.php';

// Allow both admin and sub-admin to access
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['subadmin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM research_submission WHERE is_archived = 1");
$stmt->execute();
$archived = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archived Research Papers</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 p-10">
    
    <h1 class="text-3xl font-bold text-blue-900 mb-6">📦 Archived Research Papers</h1>
    
    <button 
    onclick="history.back()" 
    class="ml-4 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 focus:bg-blue-700 focus:outline-none transition-colors duration-200 flex items-center text-sm font-medium"
    aria-label="Back to previous page">
    <i class="fas fa-arrow-left mr-2"></i>
    <span>Back</span>
    </button>

    <?php if (count($archived) === 0): ?>
        <p class="text-gray-600">No archived research papers.</p>
    <?php else: ?>
        <div class="overflow-x-auto bg-white shadow-md rounded-lg p-6 mt-6">
            <table class="w-full table-auto border-collapse">
                <thead>
                    <tr class="bg-blue-100 text-left">
                        <th class="p-3">Title</th>
                        <th class="p-3">Strand</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($archived as $paper): ?>
                        <tr class="border-b">
                            <td class="p-3"><?= htmlspecialchars($paper['title']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($paper['strand']) ?></td>
                            <td class="p-3"><?= $paper['status'] == 1 ? 'Approved' : 'Pending' ?></td>
                            <td class="p-3">
                                <a href="restore_research.php?id=<?= $paper['id'] ?>" 
                                   class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700"
                                   onclick="return confirm('Restore this paper to Research Approvals?')">
                                   ♻️ Restore
                                </a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</body>
</html>