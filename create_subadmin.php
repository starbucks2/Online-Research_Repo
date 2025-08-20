<?php
session_start();
include 'db.php';



// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "You must be logged in as an admin.";
    header("Location: admin_login.php");
    exit();
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $permissions = isset($_POST['permissions']) ? $_POST['permissions'] : [];

    // Validate inputs
    $errors = [];

    if (empty($fullname)) {
        $errors[] = "Fullname is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($permissions)) {
        $errors[] = "At least one permission must be selected";
    }

    // Check if fullname or email already exists
    $stmt = $conn->prepare("SELECT * FROM sub_admins WHERE fullname = ? OR email = ?");
    $stmt->execute([$fullname, $email]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Fullname or email already exists";
    }

    // If no errors, create sub-admin
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $permissions_json = json_encode($permissions);
        
        try {
            $stmt = $conn->prepare("INSERT INTO sub_admins (fullname, email, password, permissions, created_by, created_at) 
                                   VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$fullname, $email, $hashed_password, $permissions_json, $_SESSION['admin_id']]);

            $_SESSION['success'] = "Sub-admin created successfully!";
            header("Location: manage_subadmins.php");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Sub-Admin - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .permission-card {
            transition: all 0.3s ease;
        }
        .permission-card:hover {
            transform: translateY(-2px);
        }
        .permission-card.active {
            border: 2px solid #3b82f6;
            background-color: rgba(59, 130, 246, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex">
    <!-- Include the sidebar -->
    <?php include 'admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-8">
        <!-- Header -->
        <header class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-200">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                <div>
                    <h1 class="text-3xl font-bold text-blue-900 flex items-center">
                        <i class="fas fa-user-plus mr-3"></i> Create Sub-Admin
                    </h1>
                    <p class="text-gray-600 mt-1">Add a new sub-administrator with custom permissions</p>
                </div>
            </div>
        </header>

        <div class="max-w-4xl mx-auto">
            <!-- Back Button -->
            <div class="mb-6">
                <a href="manage_subadmins.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Sub-Admins
                </a>
            </div>

            <!-- Success Message -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <div class="flex items-center mb-2">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <span class="font-medium">Please fix the following errors:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-1">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Create Sub-Admin Form -->
            <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-200">
                <form action="create_subadmin.php" method="POST" class="space-y-8">
                    <!-- Personal Information Section -->
                    <div class="border-b border-gray-200 pb-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user mr-3 text-blue-600"></i>
                            Personal Information
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!--Fullname -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-user-tag mr-1"></i> Fullname
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-500">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <input type="text" name="fullname" 
                                           value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>" 
                                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-200"
                                           placeholder="Enter fullname" required>
                                </div>
                            </div>
                            <!-- Email -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-envelope mr-1"></i> Email Address
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-500">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <input type="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-200"
                                           placeholder="Enter email" required>
                                </div>
                            </div>
                            <!-- Password -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-lock mr-1"></i> Password
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-500">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <input type="password" name="password" id="password" 
                                           class="w-full pl-10 pr-12 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-200"
                                           placeholder="Enter password" required>
                                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700 transition duration-200">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Minimum 8 characters</p>
                            </div>
                            <!-- Confirm Password -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-lock mr-1"></i> Confirm Password
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-500">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <input type="password" name="confirm_password" id="confirm_password" 
                                           class="w-full pl-10 pr-12 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-200"
                                           placeholder="Confirm password" required>
                                    <button type="button" id="toggleConfirmPassword" class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700 transition duration-200">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Permissions Section -->
                    <div class="border-b border-gray-200 pb-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-shield-alt mr-3 text-blue-600"></i>
                            Permissions
                        </h2>
                        <p class="text-sm text-gray-600 mb-4">Select the permissions for this sub-administrator:</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Approve Research Permission -->
                            <div class="permission-card bg-blue-50 border border-blue-200 rounded-lg p-4 cursor-pointer transition-all duration-300"
                                 onclick="togglePermission('approve_research')">
                                <input type="checkbox" name="permissions[]" value="approve_research" id="approve_research" 
                                       class="sr-only" 
                                       <?php echo (isset($_POST['permissions']) && in_array('approve_research', $_POST['permissions'])) ? 'checked' : ''; ?>>
                                <div class="flex items-center">
                                    <div class="w-5 h-5 border-2 border-blue-500 rounded flex items-center justify-center mr-3">
                                        <i class="fas fa-check text-blue-500 text-xs opacity-0"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800">Approve Research</h3>
                                        <p class="text-sm text-gray-600">Review and approve research submissions</p>
                                    </div>
                                </div>
                            </div>
                            <!-- Manage Announcements Permission -->
                            <div class="permission-card bg-yellow-50 border border-yellow-200 rounded-lg p-4 cursor-pointer transition-all duration-300"
                                 onclick="togglePermission('manage_announcements')">
                                <input type="checkbox" name="permissions[]" value="manage_announcements" id="manage_announcements" 
                                       class="sr-only" 
                                       <?php echo (isset($_POST['permissions']) && in_array('manage_announcements', $_POST['permissions'])) ? 'checked' : ''; ?>>
                                <div class="flex items-center">
                                    <div class="w-5 h-5 border-2 border-yellow-500 rounded flex items-center justify-center mr-3">
                                        <i class="fas fa-check text-yellow-500 text-xs opacity-0"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800">Manage Announcements</h3>
                                        <p class="text-sm text-gray-600">Create, edit, and delete announcements</p>
                                    </div>
                                </div>
                            </div>
                            <!-- Upload Research Permission -->
                            <div class="permission-card bg-pink-50 border border-pink-200 rounded-lg p-4 cursor-pointer transition-all duration-300"
                                 onclick="togglePermission('upload_research')">
                                <input type="checkbox" name="permissions[]" value="upload_research" id="upload_research" 
                                       class="sr-only" 
                                       <?php echo (isset($_POST['permissions']) && in_array('upload_research', $_POST['permissions'])) ? 'checked' : ''; ?>>
                                <div class="flex items-center">
                                    <div class="w-5 h-5 border-2 border-pink-500 rounded flex items-center justify-center mr-3">
                                        <i class="fas fa-check text-pink-500 text-xs opacity-0"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800">Upload Research</h3>
                                        <p class="text-sm text-gray-600">Upload new research documents</p>
                                    </div>
                                </div>
                            </div>
                            <!-- Verify Students Permission -->
                            <div class="permission-card bg-green-50 border border-green-200 rounded-lg p-4 cursor-pointer transition-all duration-300"
                                 onclick="togglePermission('verify_students')">
                                <input type="checkbox" name="permissions[]" value="verify_students" id="verify_students" 
                                       class="sr-only"
                                       <?php echo (isset($_POST['permissions']) && in_array('verify_students', $_POST['permissions'])) ? 'checked' : ''; ?>>
                                <div class="flex items-center">
                                    <div class="w-5 h-5 border-2 border-green-500 rounded flex items-center justify-center mr-3">
                                        <i class="fas fa-check text-green-500 text-xs opacity-0"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800">Verify Students</h3>
                                        <p class="text-sm text-gray-600">Verify new student accounts</p>
                                    </div>
                                </div>
                            </div>
                            <!-- Manage Repository Permission -->
                            <div class="permission-card bg-purple-50 border border-purple-200 rounded-lg p-4 cursor-pointer transition-all duration-300"
                                 onclick="togglePermission('manage_repository')">
                                <input type="checkbox" name="permissions[]" value="manage_repository" id="manage_repository" 
                                       class="sr-only"
                                       <?php echo (isset($_POST['permissions']) && in_array('manage_repository', $_POST['permissions'])) ? 'checked' : ''; ?>>
                                <div class="flex items-center">
                                    <div class="w-5 h-5 border-2 border-purple-500 rounded flex items-center justify-center mr-3">
                                        <i class="fas fa-check text-purple-500 text-xs opacity-0"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800">Manage Repository</h3>
                                        <p class="text-sm text-gray-600">Manage research repository</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end pt-4">
                        <button type="submit" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-medium py-3 px-8 rounded-lg shadow-lg hover:shadow-xl transition-all duration-300 flex items-center">
                            <i class="fas fa-plus-circle mr-2"></i>
                            Create Sub-Admin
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
            const icon = toggleBtn.querySelector('i');
            
            if (!toggleBtn || !passwordInput) return;
            
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }
        
        // Setup password toggles
        setupPasswordToggle('togglePassword', 'password');
        setupPasswordToggle('toggleConfirmPassword', 'confirm_password');
        
        // Toggle permission checkboxes when clicking on the card
        function togglePermission(permission) {
            const checkbox = document.getElementById(permission);
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                updatePermissionCard(checkbox);
            }
        }
        
        // Update the visual state of permission cards
        function updatePermissionCard(checkbox) {
            const card = checkbox.closest('.permission-card');
            if (checkbox.checked) {
                card.classList.add('active');
                const checkIcon = card.querySelector('.fa-check');
                if (checkIcon) {
                    checkIcon.parentElement.classList.remove('opacity-0');
                }
            } else {
                card.classList.remove('active');
                const checkIcon = card.querySelector('.fa-check');
                if (checkIcon) {
                    checkIcon.parentElement.classList.add('opacity-0');
                }
            }
        }
        
        // Initialize permission cards
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize all permission cards
            document.querySelectorAll('input[name="permissions[]"]').forEach(checkbox => {
                updatePermissionCard(checkbox);
                checkbox.addEventListener('change', function() {
                    updatePermissionCard(this);
                });
            });
            
            // Prevent form submission if no permissions are selected
            document.querySelector('form').addEventListener('submit', function(e) {
                const permissions = document.querySelectorAll('input[name="permissions[]"]:checked');
                if (permissions.length === 0) {
                    e.preventDefault();
                    alert('Please select at least one permission.');
                }
            });
        });
    </script>
</body>
</html>