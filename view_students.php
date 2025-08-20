<?php
session_start();
include 'db.php';

// Check if admin or a permitted sub-admin is logged in
$is_admin = isset($_SESSION['admin_id']);
$is_subadmin = isset($_SESSION['subadmin_id']);
$can_view = false;
$user_role = '';

if ($is_admin) {
    $can_view = true;
    $user_role = 'admin';
} elseif ($is_subadmin) {
    $permissions = json_decode($_SESSION['permissions'] ?? '[]', true);
    if (in_array('verify_students', $permissions)) {
        $can_view = true;
        $user_role = 'subadmin';
    }
}

if (!$can_view) {
    $_SESSION['error'] = "You do not have permission to access this page.";
    if ($is_subadmin) {
        header("Location: subadmin_dashboard.php");
    } else {
        header("Location: login.php");
    }
    exit();
}


// Query to get all students using PDO
$query = "SELECT * FROM students ORDER BY lastname, firstname";
$stmt = $conn->prepare($query);
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Students</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex">

    <!-- Sidebar -->
    <?php 
    if ($user_role === 'admin') {
        include 'admin_sidebar.php';
    } else {
        include 'subadmin_sidebar.php';
    }
    ?>

    <!-- Main Content -->
    <main class="flex-1 p-10">
        <div class="bg-white rounded-lg shadow-md p-8 mb-8">
            <h2 class="text-4xl font-extrabold text-blue-900 mb-6">All Registered Students</h2>
            
            <!-- Display Students -->
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">LRN NO.</th>
                            <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">First Name</th>
                            <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Last Name</th>
                            <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($row['lrn']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($row['firstname']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($row['lastname']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($row['email']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                    <?php if ($row['is_verified']): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            Verified
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            Not Verified
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="showProfileModal('<?php echo htmlspecialchars(addslashes($row['firstname'])); ?>', '<?php echo htmlspecialchars(addslashes($row['lastname'])); ?>', '<?php echo htmlspecialchars($row['email']); ?>', '<?php echo htmlspecialchars($row['profile_pic']); ?>')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md transition duration-150 ease-in-out flex items-center">
                                        <i class="fas fa-eye mr-2"></i>View
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Profile Modal -->
            <div id="profileModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden transition-opacity duration-300">
                <div class="bg-white rounded-lg shadow-xl p-8 max-w-sm w-full relative transform transition-all duration-300 scale-95">
                    <button onclick="closeProfileModal()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                    <div class="flex flex-col items-center text-center">
                        <img id="modalProfilePic" src="" alt="Profile Picture" class="w-32 h-32 rounded-full border-4 border-blue-500 mb-4 object-cover shadow-lg">
                        <h3 id="modalName" class="text-2xl font-bold text-gray-800 mb-1"></h3>
                        <p id="modalEmail" class="text-gray-600"></p>
                    </div>
                </div>
            </div>

            <script>
                const profileModal = document.getElementById('profileModal');
                const modalContent = profileModal.querySelector('.transform');

                function showProfileModal(firstname, lastname, email, profilePic) {
                    document.getElementById('modalName').textContent = firstname + ' ' + lastname;
                    document.getElementById('modalEmail').textContent = email;
                    document.getElementById('modalProfilePic').src = profilePic ? 'images/' + profilePic : 'images/default.jpg';
                    
                    profileModal.classList.remove('hidden');
                    setTimeout(() => {
                        profileModal.style.opacity = '1';
                        modalContent.style.transform = 'scale(1)';
                    }, 10);
                }

                function closeProfileModal() {
                    profileModal.style.opacity = '0';
                    modalContent.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        profileModal.classList.add('hidden');
                    }, 300);
                }

                // Close modal on outside click
                profileModal.addEventListener('click', function(e) {
                    if (e.target === profileModal) {
                        closeProfileModal();
                    }
                });
            </script>
            
            <a href="<?php echo $user_role === 'admin' ? 'admin_dashboard.php' : 'subadmin_dashboard.php'; ?>" class="mt-6 inline-block bg-gray-600 text-white py-2 px-4 rounded-md hover:bg-gray-700 transition duration-150 ease-in-out">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>
    </main>
   
</body>
</html>
