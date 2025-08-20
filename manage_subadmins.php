<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "You must be logged in as an admin.";
    header("Location: admin_login.php");
    exit();
}

// Handle delete action
if (isset($_GET['delete'])) {
    $subadmin_id = $_GET['delete'];

    // Prevent deleting yourself
    if ($subadmin_id == $_SESSION['admin_id']) {
        $_SESSION['error'] = "You cannot delete your own account.";
    } else {
        try {
            // Prepare the DELETE statement
            $stmt = $conn->prepare("DELETE FROM sub_admins WHERE id = :subadmin_id");
            $stmt->bindParam(':subadmin_id', $subadmin_id, PDO::PARAM_INT);
            $stmt->execute();

            // Check if any row was affected
            if ($stmt->rowCount()) {
                $_SESSION['success'] = "Sub-admin deleted successfully!";
            } else {
                $_SESSION['error'] = "Sub-admin not found or could not be deleted.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting sub-admin: " . $e->getMessage();
        }
    }
    header("Location: manage_subadmins.php");
    exit();
}

// Fetch all sub-admins
$stmt = $conn->prepare("SELECT * FROM sub_admins ORDER BY created_at DESC");
$stmt->execute();
$subadmins = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sub-Admins</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex">

    <!-- Sidebar -->
    <?php include 'admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-10">
        <div class="bg-white rounded-lg shadow-md p-8">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-3xl font-bold text-blue-900">Manage Sub-Admins</h2>
                <a href="create_subadmin.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 flex items-center">
                    <i class="fas fa-plus mr-2"></i> Create New
                </a>
            </div>
            
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Sub-Admins Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Permissions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($subadmins)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No sub-admins found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subadmins as $subadmin): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subadmin['id']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subadmin['fullname']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subadmin['email']); ?></td>
                                    <td class="px-6 py-4">
                                        <?php 
                                            $permissions = json_decode($subadmin['permissions'], true);
                                            if (is_array($permissions)) {
                                                echo implode(', ', array_map('ucfirst', str_replace('_', ' ', array_keys($permissions))));
                                            }
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php echo date('M j, Y', strtotime($subadmin['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="edit_subadmin.php?id=<?php echo $subadmin['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="manage_subadmins.php?delete=<?php echo $subadmin['id']; ?>" 
                                           class="text-red-600 hover:text-red-900"
                                           onclick="return confirm('Are you sure you want to delete this sub-admin?')">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>
