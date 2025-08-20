<?php
session_start();
include 'db.php';

// Check if a user is logged in (either admin or sub-admin)
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['subadmin_id'])) {
    $_SESSION['error'] = "You must be logged in to access this page.";
    header("Location: login.php");
    exit();
}

// By default, assume the user does not have permission
$can_manage_announcements = false;

// An admin always has permission
if (isset($_SESSION['admin_id'])) {
    $can_manage_announcements = true;
} 
// A sub-admin needs the specific 'manage_announcements' permission
elseif (isset($_SESSION['subadmin_id'])) {
    $permissions = json_decode($_SESSION['permissions'] ?? '[]', true);
    if (in_array('manage_announcements', $permissions)) {
        $can_manage_announcements = true;
    }
}

// If the user does not have permission, redirect them to their dashboard
if (!$can_manage_announcements) {
    $_SESSION['error'] = "You do not have permission to manage announcements.";
    $redirect_url = isset($_SESSION['subadmin_id']) ? 'subadmin_dashboard.php' : 'admin_dashboard.php';
    header("Location: $redirect_url");
    exit();
}

// Fetch announcements from the database
try {
    $stmt = $conn->prepare("SELECT * FROM announcements ORDER BY created_at DESC");
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    $announcements = [];
}
?>

<!DOCTYPE html>
<html lang="en" class="<?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .status-badge {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-active { background-color: #dcfce7; color: #166534; }
        .status-expired { background-color: #fee2e2; color: #991b1b; }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900 flex">

<!-- Dynamically include the correct sidebar -->
<?php include 'subadmin_sidebar.php'; ?>

<!-- Main Content -->
<main class="flex-1 p-6 md:p-10">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6 md:p-8 mb-8">
        <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-6">📢 Manage Announcements</h2>

        <!-- Display success or error messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg dark:bg-green-900 dark:border-green-700 dark:text-green-200">
                <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg dark:bg-red-900 dark:border-red-700 dark:text-red-200">
                <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Add New Announcement Form -->
        <form action="add_announcement.php" method="POST" class="mb-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="title" class="block text-gray-700 dark:text-gray-300 font-medium mb-2">Announcement Title</label>
                    <input type="text" id="title" name="title" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white dark:border-gray-600" placeholder="Enter announcement title">
                </div>
                <div>
                    <label for="deadline" class="block text-gray-700 dark:text-gray-300 font-medium mb-2">Submission Deadline</label>
                    <input type="datetime-local" id="deadline" name="deadline" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white dark:border-gray-600">
                </div>
            </div>
            <div class="mt-4">
                <label for="content" class="block text-gray-700 dark:text-gray-300 font-medium mb-2">Announcement Content</label>
                <textarea id="content" name="content" rows="4" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white dark:border-gray-600" placeholder="Enter announcement details"></textarea>
            </div>
            <div class="mt-4">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-plus-circle mr-2"></i>Post Announcement
                </button>
            </div>
        </form>

        <!-- Display Current Announcements -->
        <div>
            <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-4">Recent Announcements</h3>
            <?php if ($announcements): ?>
                <?php foreach ($announcements as $announcement): ?>
                    <?php
                    $deadline = new DateTime($announcement['deadline']);
                    $now = new DateTime();
                    $isExpired = $deadline < $now;
                    $statusClass = $isExpired ? 'status-expired' : 'status-active';
                    $statusText = $isExpired ? 'Expired' : 'Active';
                    ?>
                    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-4 relative border-l-4 border-blue-500">
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="text-lg font-semibold text-blue-900 dark:text-blue-300"><?= htmlspecialchars($announcement['title']) ?></h4>
                            <span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300 mt-2"><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                        <div class="mt-2 text-sm text-gray-500 dark:text-gray-400">Deadline: <?= date("F j, Y g:i A", strtotime($announcement['deadline'])) ?></div>
                        
                        <div class="absolute top-4 right-4 flex space-x-2">
                            <a href="edit_announcement.php?id=<?= $announcement['id'] ?>"
                               class="inline-flex items-center gap-1 text-sm font-semibold px-3 py-1.5 rounded-lg shadow-sm border border-yellow-400 bg-yellow-100 text-yellow-800 hover:bg-yellow-200 hover:text-yellow-900 dark:bg-yellow-900 dark:text-yellow-200 dark:border-yellow-500 dark:hover:bg-yellow-800 dark:hover:text-yellow-100 transition duration-150">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                            <form action="delete_announcement.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this announcement?');" class="inline">
                                <input type="hidden" name="id" value="<?= $announcement['id'] ?>">
                                <button type="submit"
                                    class="inline-flex items-center gap-1 text-sm font-semibold px-3 py-1.5 rounded-lg shadow-sm border border-red-400 bg-red-100 text-red-700 hover:bg-red-200 hover:text-red-900 dark:bg-red-900 dark:text-red-200 dark:border-red-500 dark:hover:bg-red-800 dark:hover:text-red-100 transition duration-150">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-gray-600 dark:text-gray-400">No announcements posted yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

</body>
</html>