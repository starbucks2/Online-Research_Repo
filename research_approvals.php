<?php
session_start();
include 'db.php';

// Check if user is logged in (either admin or sub-admin)
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['subadmin_id'])) {
    $_SESSION['error'] = "You must be logged in to access this page.";
    header("Location: login.php");
    exit();
}

// Determine who is logged in and what their permissions are
$is_admin = isset($_SESSION['admin_id']);
$is_subadmin = isset($_SESSION['subadmin_id']);
$can_approve_research = false;
$can_archive_research = false;

if ($is_admin) {
    // Admins can do everything
    $can_approve_research = true;
    $can_archive_research = true;
} elseif ($is_subadmin) {
    // Sub-admins need specific permissions
    $permissions = json_decode($_SESSION['permissions'] ?? '[]', true);
    $can_approve_research = in_array('approve_research', $permissions);
    $can_archive_research = in_array('archive_research', $permissions); // Assuming a separate permission for archiving
}

// --- ACTION HANDLING --

// Approve research submission
if (isset($_POST['approve'])) {
    if (!$can_approve_research) {
        $_SESSION['error'] = "You don't have permission to approve research.";
    } else {
        $research_id = $_POST['research_id'];
        $approve_stmt = $conn->prepare("UPDATE research_submission SET status = 1 WHERE id = ?");
        if ($approve_stmt->execute([$research_id])) {
            $_SESSION['success'] = "Research approved successfully.";
        } else {
            $_SESSION['error'] = "Failed to approve research.";
        }
    }
    header("Location: research_approvals.php");
    exit();
}

// Archive research submission
if (isset($_POST['archive'])) {
    // For this page, we assume anyone who can see it can archive pending items.
    // You could tie this to a specific permission like `$can_archive_research` if needed.
    $research_id = $_POST['research_id'];
    $archive_stmt = $conn->prepare("UPDATE research_submission SET is_archived = 1 WHERE id = ?");
    if ($archive_stmt->execute([$research_id])) {
        $_SESSION['success'] = "Research has been archived and removed from this list.";
    } else {
        $_SESSION['error'] = "Failed to archive research.";
    }
    header("Location: research_approvals.php");
    exit();
}

// --- DATA FETCHING ---
// **THE FIX IS HERE**: Added "AND is_archived = 0" to the query
// This fetches research that is pending AND NOT archived.
$research_stmt = $conn->prepare("SELECT * FROM research_submission WHERE status = 0 AND is_archived = 0 ORDER BY submission_date DESC");
$research_stmt->execute();
$pending_research = $research_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" class="<?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Approvals</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        function toggleDarkMode() { document.getElementById('darkModeForm').submit(); }
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 flex min-h-screen">
    
    <!-- Dynamically include the correct sidebar -->
    <?php 
    if ($is_admin) {
        include 'admin_sidebar.php';
    } elseif ($is_subadmin) {
        include 'subadmin_sidebar.php';
    }
    ?>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-4 md:mb-0 flex items-center">
                <i class="fas fa-check-double mr-3"></i> Research Approvals
            </h2>
            
            <!-- Dark Mode Toggle -->
            <form id="darkModeForm" method="post" class="inline">
                <button type="button" onclick="toggleDarkMode()" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition duration-200 flex items-center">
                    <i class="fas <?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'fa-sun' : 'fa-moon' ?> mr-2"></i>
                    <span><?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'Light Mode' : 'Dark Mode' ?></span>
                </button>
            </form>
        </header>

        <!-- Display Success or Error Message -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg dark:bg-green-900 dark:border-green-700 dark:text-green-200 flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg dark:bg-red-900 dark:border-red-700 dark:text-red-200 flex items-center">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <span><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead class="bg-gray-200 dark:bg-gray-700">
                        <tr>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Title</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Abstract</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Year</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Members</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Document</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php if (count($pending_research) > 0): ?>
                            <?php foreach ($pending_research as $research): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-150">
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-900 dark:text-white"><?= htmlspecialchars($research['title']); ?></td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300 max-w-xs truncate" title="<?= htmlspecialchars($research['abstract']); ?>"><?= htmlspecialchars($research['abstract']); ?></td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300"><?= htmlspecialchars($research['year']); ?></td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300"><?= htmlspecialchars($research['members']); ?></td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3">
                                        <?php if (!empty($research['document'])): ?>
                                            <a href="<?= htmlspecialchars($research['document']); ?>" target="_blank" class="inline-flex items-center text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                                <i class="fas fa-file-pdf mr-1"></i> View PDF
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-500 dark:text-gray-400">No file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3">
                                        <div class="flex flex-wrap gap-2">
                                            <?php if ($can_approve_research): ?>
                                                <form method="POST" action="research_approvals.php" class="inline">
                                                    <input type="hidden" name="research_id" value="<?= $research['id']; ?>">
                                                    <button type="submit" name="approve" class="inline-flex items-center bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded transition duration-200" onclick="return confirm('Are you sure you want to approve this research?')">
                                                        <i class="fas fa-check mr-1"></i> Approve
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="POST" action="research_approvals.php" class="inline">
                                                <input type="hidden" name="research_id" value="<?= $research['id']; ?>">
                                                <button type="submit" name="archive" class="inline-flex items-center bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded transition duration-200" onclick="return confirm('Are you sure you want to archive this research?')">
                                                    <i class="fas fa-archive mr-1"></i> Archive
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-8 text-gray-600 dark:text-gray-400">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-folder-open text-4xl mb-2 opacity-50"></i>
                                        <span class="text-lg">No pending research submissions.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>