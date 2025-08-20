<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "You must be logged in as an admin.";
    header("Location: admin_login.php");
    exit();
}

// Get sub-admin id
$subadmin_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($subadmin_id <= 0) {
    $_SESSION['error'] = 'Invalid sub-admin ID.';
    header('Location: manage_subadmins.php');
    exit();
}

// Fetch existing record
$stmt = $conn->prepare("SELECT * FROM sub_admins WHERE id = ?");
$stmt->execute([$subadmin_id]);
$subadmin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subadmin) {
    $_SESSION['error'] = 'Sub-admin not found.';
    header('Location: manage_subadmins.php');
    exit();
}

// We'll show flash messages from session (set by update_subadmin.php)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sub-Admin - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .permission-card { transition: all 0.3s ease; }
        .permission-card:hover { transform: translateY(-2px); }
        .permission-card.active { border: 2px solid #3b82f6; background-color: rgba(59,130,246,0.08); }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex">
    <?php include 'admin_sidebar.php'; ?>
    <main class="flex-1 p-8">
        <header class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-200">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                <div>
                    <h1 class="text-3xl font-bold text-blue-900 flex items-center"><i class="fas fa-user-edit mr-3"></i> Edit Sub-Admin</h1>
                    <p class="text-gray-600 mt-1">Update sub-administrator details and permissions</p>
                </div>
            </div>
        </header>

        <div class="max-w-4xl mx-auto">
            <div class="mb-6">
                <a href="manage_subadmins.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Sub-Admins
                </a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <div class="flex items-center mb-2"><i class="fas fa-exclamation-triangle mr-2"></i><span class="font-medium">Please fix the following errors:</span></div>
                    <ul class="list-disc pl-5 space-y-1">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-200">
                <form action="update_subadmin.php" method="POST" class="space-y-8">
                    <input type="hidden" name="target_id" value="<?= $subadmin_id ?>">
                    <div class="border-b border-gray-200 pb-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center"><i class="fas fa-user mr-3 text-blue-600"></i> Personal Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Fullname</label>
                                <input type="text" name="fullname" value="<?= htmlspecialchars($subadmin['fullname'] ?? '') ?>" class="w-full pl-3 pr-4 py-3 border border-gray-300 rounded-lg" placeholder="Enter fullname" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($subadmin['email'] ?? '') ?>" class="w-full pl-3 pr-4 py-3 border border-gray-300 rounded-lg" placeholder="Enter email" required>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Current Password <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input type="password" name="current_password" id="current_password" class="w-full pl-3 pr-12 py-3 border border-gray-300 rounded-lg" placeholder="Enter current password">
                                    <button type="button" id="toggleCurrentPassword" class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700"><i class="fas fa-eye"></i></button>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Required to change password (for self-edit).</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Password (leave blank to keep current)</label>
                                <div class="relative">
                                    <input type="password" name="new_password" id="new_password" class="w-full pl-3 pr-12 py-3 border border-gray-300 rounded-lg" placeholder="New password">
                                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700"><i class="fas fa-eye"></i></button>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Minimum 8 characters</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                                <div class="relative">
                                    <input type="password" name="confirm_password" id="confirm_password" class="w-full pl-3 pr-12 py-3 border border-gray-300 rounded-lg" placeholder="Confirm password">
                                    <button type="button" id="toggleConfirmPassword" class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border-b border-gray-200 pb-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center"><i class="fas fa-shield-alt mr-3 text-blue-600"></i> Permissions</h2>
                        <p class="text-sm text-gray-600 mb-4">Select the permissions for this sub-administrator:</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <?php
                                $existing_permissions = json_decode($subadmin['permissions'] ?? '[]', true);
                                if (!is_array($existing_permissions)) $existing_permissions = [];
                                $perms = [
                                    'approve_research' => ['title' => 'Approve Research', 'desc' => 'Review and approve research submissions', 'color' => 'blue'],
                                    'manage_announcements' => ['title' => 'Manage Announcements', 'desc' => 'Create, edit, and delete announcements', 'color' => 'yellow'],
                                    'upload_research' => ['title' => 'Upload Research', 'desc' => 'Upload new research documents', 'color' => 'pink'],
                                    'verify_students' => ['title' => 'Verify Students', 'desc' => 'Verify new student accounts', 'color' => 'green'],
                                    'manage_repository' => ['title' => 'Manage Repository', 'desc' => 'Manage research repository', 'color' => 'purple'],
                                ];
                                foreach ($perms as $key => $meta):
                                    $checked = in_array($key, $existing_permissions) ? 'checked' : '';
                            ?>
                            <div class="permission-card bg-<?= ($meta['color']) ?>-50 border border-<?= ($meta['color']) ?>-200 rounded-lg p-4 cursor-pointer" onclick="togglePermission('<?= $key ?>')">
                                <input type="checkbox" name="permissions[]" value="<?= $key ?>" id="<?= $key ?>" class="sr-only" <?= $checked ?> >
                                <div class="flex items-center">
                                    <div class="w-5 h-5 border-2 border-<?= ($meta['color']) ?>-500 rounded flex items-center justify-center mr-3">
                                        <i class="fas fa-check text-<?= ($meta['color']) ?>-500 text-xs opacity-0"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800"><?= $meta['title'] ?></h3>
                                        <p class="text-sm text-gray-600"><?= $meta['desc'] ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-medium py-3 px-8 rounded-lg shadow-lg hover:shadow-xl transition-all duration-300 flex items-center">
                            <i class="fas fa-save mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Toggle password visibility
        function setupPasswordToggle(toggleBtnId, passwordInputId) {
            const toggleBtn = document.getElementById(toggleBtnId);
            const passwordInput = document.getElementById(passwordInputId);
            if (!toggleBtn || !passwordInput) return;
            const icon = toggleBtn.querySelector('i');
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }
    setupPasswordToggle('toggleCurrentPassword', 'current_password');
    setupPasswordToggle('togglePassword', 'new_password');
    setupPasswordToggle('toggleConfirmPassword', 'confirm_password');

        // Toggle permission checkbox when clicking card
        function togglePermission(permission) {
            const checkbox = document.getElementById(permission);
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                updatePermissionCard(checkbox);
            }
        }

        function updatePermissionCard(checkbox) {
            const card = checkbox.closest('.permission-card');
            if (!card) return;
            const checkIcon = card.querySelector('.fa-check');
            if (checkbox.checked) {
                card.classList.add('active');
                if (checkIcon) checkIcon.parentElement.classList.remove('opacity-0');
            } else {
                card.classList.remove('active');
                if (checkIcon) checkIcon.parentElement.classList.add('opacity-0');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[name="permissions[]"]').forEach(cb => updatePermissionCard(cb));

            // Prevent submit without permissions
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const permissions = document.querySelectorAll('input[name="permissions[]"]:checked');
                    if (permissions.length === 0) {
                        e.preventDefault();
                        alert('Please select at least one permission.');
                        return;
                    }

                    // Password validation: require current password if changing password (for self-edit)
                    const currentPass = document.getElementById('current_password');
                    const newPass = document.getElementById('new_password');
                    const confirmPass = document.getElementById('confirm_password');
                    const currentVal = currentPass ? currentPass.value.trim() : '';
                    const newVal = newPass ? newPass.value.trim() : '';
                    const confirmVal = confirmPass ? confirmPass.value.trim() : '';

                    // If changing password, require all three fields
                    if (newVal !== '' || confirmVal !== '' || currentVal !== '') {
                        if (currentVal === '') {
                            e.preventDefault();
                            alert('Please enter your current password to change password.');
                            return;
                        }
                        if (newVal === '' || confirmVal === '') {
                            e.preventDefault();
                            alert('Please fill both new password fields or leave all empty.');
                            return;
                        }
                        if (newVal !== confirmVal) {
                            e.preventDefault();
                            alert('Passwords do not match.');
                            return;
                        }
                        if (newVal.length < 8) {
                            e.preventDefault();
                            alert('New password must be at least 8 characters long.');
                            return;
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
