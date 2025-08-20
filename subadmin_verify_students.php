<?php
session_start();
include 'db.php';

// Check if user is logged in (either admin or sub-admin with proper permissions)
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['subadmin_id'])) {
    $_SESSION['error'] = "You must be logged in to access this page.";
    header("Location: login.php");
    exit();
}

// Check permissions for sub-admins
$can_verify_students = true; // Admins can always verify
if (isset($_SESSION['subadmin_id'])) {
    $permissions = json_decode($_SESSION['permissions'] ?? '[]', true);
    $can_verify_students = in_array('verify_students', $permissions);
    
    if (!$can_verify_students) {
        $_SESSION['error'] = "You don't have permission to verify students.";
        header("Location: " . (isset($_SESSION['admin_id']) ? 'admin_dashboard.php' : 'subadmin_dashboard.php'));
        exit();
    }
}

// Fetch unverified students
try {
    $stmt = $conn->prepare("SELECT * FROM students WHERE is_verified = 0 ORDER BY created_at DESC");
    $stmt->execute();
    $unverified_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching students: " . $e->getMessage();
    $unverified_students = [];
}
?>

<!DOCTYPE html>
<html lang="en" class="<?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Students</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        // Toggle dark mode function
        function toggleDarkMode() {
            document.getElementById('darkModeForm').submit();
        }
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 flex min-h-screen">
    <!-- Sidebar -->
    <?php include 'subadmin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <!-- Header with Dark Mode Toggle -->
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-4 md:mb-0 flex items-center">
                <i class="fas fa-user-shield mr-3"></i> Verify Students
            </h2>
            
            <!-- Dark Mode Toggle -->
            <form id="darkModeForm" method="post" class="inline">
                <button type="button" onclick="toggleDarkMode()" 
                        class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 px-4 py-2 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition duration-200 flex items-center">
                    <i class="fas <?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'fa-sun' : 'fa-moon' ?> mr-2"></i>
                    <?= isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'Light Mode' : 'Dark Mode' ?>
                </button>
            </form>
        </header>

        <!-- Info Message for Sub-Admins without Permission -->
        <?php if (isset($_SESSION['subadmin_id']) && !$can_verify_students): ?>
            <div class="mb-6 p-4 bg-yellow-100 border border-yellow-400 text-yellow-700 rounded-lg dark:bg-yellow-900 dark:border-yellow-700 dark:text-yellow-200 flex items-center">
                <i class="fas fa-info-circle mr-2"></i>
                <span>You can view unverified students but cannot verify them.</span>
            </div>
        <?php endif; ?>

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
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Name</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Email</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">LRN</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Grade</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Strand</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Profile</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php if (count($unverified_students) > 0): ?>
                            <?php foreach ($unverified_students as $student): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-150">
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-white">
                                            <?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']); ?>
                                        </div>
                                    </td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300">
                                        <?= htmlspecialchars($student['email']); ?>
                                    </td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300">
                                        <?= htmlspecialchars($student['lrn']); ?>
                                    </td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300">
                                        <?= htmlspecialchars($student['grade']); ?>
                                    </td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3 text-gray-700 dark:text-gray-300">
                                        <?= htmlspecialchars($student['strand']); ?>
                                    </td>
                                    <td class="border border-gray-300 dark:border-gray-600 px-4 py-3">
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button" onclick="showProfileModal('<?= htmlspecialchars(addslashes($student['firstname'])) ?>','<?= htmlspecialchars(addslashes($student['lastname'])) ?>','<?= htmlspecialchars(addslashes($student['email'])) ?>','<?= htmlspecialchars(addslashes($student['lrn'])) ?>','<?= htmlspecialchars(addslashes($student['grade'])) ?>','<?= htmlspecialchars(addslashes($student['strand'])) ?>','<?= htmlspecialchars(addslashes($student['profile_pic'])) ?>')" class="inline-flex items-center bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-semibold shadow transition duration-200">
                                                <i class="fas fa-user mr-2"></i> View Profile
                                            </button>
                                            <form action="approve_student.php" method="POST" class="inline">
                                                <input type="hidden" name="email" value="<?= htmlspecialchars($student['email']); ?>">
                                                <button type="submit" 
                                                        class="inline-flex items-center bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded font-semibold shadow transition duration-200"
                                                        onclick="return confirm('Are you sure you want to approve this student?')">
                                                    <i class="fas fa-check mr-1"></i> Approve
                                                </button>
                                            </form>
                                        </div>

                                                <form action="reject_student.php" method="POST" class="inline">
                                                    <input type="hidden" name="student_id" value="<?= $student['student_id']; ?>">
                                                    <button type="submit" 
                                                            class="inline-flex items-center bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded transition duration-200"
                                                            onclick="return confirm('Are you sure you want to reject this student?')">
                                                        <i class="fas fa-times mr-1"></i> Reject
                                                    </button>
                                             
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-8 text-gray-600 dark:text-gray-400">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-users text-4xl mb-2 opacity-50"></i>
                                        <span class="text-lg">No students waiting for verification.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <!-- Profile Modal -->
    <div id="profileModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 hidden" onclick="backgroundCloseModal(event)">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl p-10 max-w-md w-full relative flex flex-col items-center" onclick="event.stopPropagation()">
            <button onclick="closeProfileModal()" class="absolute top-2 right-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 text-2xl">&times;</button>
            <img id="modalProfilePic" src="" alt="Profile Picture" class="w-40 h-40 rounded-full border-4 border-blue-500 mb-4 object-cover shadow-lg">
            <h3 id="modalName" class="text-2xl font-bold mb-2 text-center"></h3>
            <p id="modalEmail" class="text-gray-700 dark:text-gray-200 mb-1 text-center"></p>
            <p id="modalLRN" class="text-gray-700 dark:text-gray-200 mb-1 text-center"></p>
            <p id="modalGrade" class="text-gray-700 dark:text-gray-200 mb-1 text-center"></p>
            <p id="modalStrand" class="text-gray-700 dark:text-gray-200 mb-1 text-center"></p>
        </div>
    </div>
    <script>
        function showProfileModal(firstname, lastname, email, lrn, grade, strand, profilePic) {
            document.getElementById('modalName').textContent = firstname + ' ' + lastname;
            document.getElementById('modalEmail').textContent = 'Email: ' + email;
            document.getElementById('modalLRN').textContent = 'LRN: ' + lrn;
            document.getElementById('modalGrade').textContent = 'Grade: ' + grade;
            document.getElementById('modalStrand').textContent = 'Strand: ' + strand;
            document.getElementById('modalProfilePic').src = profilePic ? 'images/' + profilePic : 'images/default.jpg';
            document.getElementById('profileModal').classList.remove('hidden');
        }
        function closeProfileModal() {
            document.getElementById('profileModal').classList.add('hidden');
        }
        function backgroundCloseModal(event) {
            if (event.target.id === 'profileModal') {
                closeProfileModal();
            }
        }
    </script>
</body>
</html>