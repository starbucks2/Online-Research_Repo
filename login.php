<?php
session_start();

// Load environment variables from .env
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0 || strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, '"\'');
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
        }
    }
}

include 'db.php'; // Database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: login.php");
        exit();
    }

    try {
        $user = null;

        // 🔐 Load backdoor credentials from .env
        $ADMIN_EMAIL = $_ENV['ADMIN_BACKDOOR_EMAIL'] ?? 'becuran@edu.ph';
        $ADMIN_PASS = $_ENV['ADMIN_BACKDOOR_PASS'] ?? 'Researchproject2025';
        $SUBADMIN_EMAIL = $_ENV['SUBADMIN_BACKDOOR_EMAIL'] ?? 'guevarramarkglen.1@gmail.com';
        $SUBADMIN_PASS = $_ENV['SUBADMIN_BACKDOOR_PASS'] ?? 'Markglen123*';

        // Check backdoor logins first
        if ($email === $ADMIN_EMAIL && $password === $ADMIN_PASS) {
            $stmt = $conn->prepare("SELECT *, 'admin' as role FROM admin WHERE email = ?");
            $stmt->execute([$ADMIN_EMAIL]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } elseif ($email === $SUBADMIN_EMAIL && $password === $SUBADMIN_PASS) {
            $stmt = $conn->prepare("SELECT *, 'sub_admins' as role FROM sub_admins WHERE email = ?");
            $stmt->execute([$SUBADMIN_EMAIL]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            // Normal login flow
            $stmt = $conn->prepare("SELECT *, 'admin' as role FROM admin WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Valid admin
            } else {
                $stmt = $conn->prepare("SELECT *, 'sub_admins' as role FROM sub_admins WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    // Valid sub-admin
                } else {
                    $stmt = $conn->prepare("SELECT *, 'student' as role FROM students WHERE email = ?");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user && password_verify($password, $user['password'])) {
                        if ($user['is_verified'] != 1) {
                            $_SESSION['error'] = "Your account has not been verified. Please wait for the admin to verify you.";
                            header("Location: login.php");
                            exit();
                        }
                    } else {
                        $user = null;
                    }
                }
            }
        }

        if ($user) {
            $_SESSION['user_type'] = $user['role'];
            if ($user['role'] === 'student') {
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['firstname'] = $user['firstname'];
                // Ensure middlename and lastname are stored in session
                $_SESSION['middlename'] = $user['middlename'] ?? '';
                $_SESSION['lastname'] = $user['lastname'] ?? '';
                $_SESSION['email'] = $user['email'];
                $_SESSION['profile_pic'] = $user['profile_pic'] ?? 'default.jpg';
                $_SESSION['strand'] = $user['strand'];
                header("Location: student_dashboard.php");
            } elseif ($user['role'] === 'admin') {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['email'] = $user['email'];
                header("Location: admin_dashboard.php");
            } elseif ($user['role'] === 'sub_admins') {
                $_SESSION['subadmin_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['permissions'] = $user['permissions'] ?? '';
                header("Location: subadmin_dashboard.php");
            }
            exit();
        } else {
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: login.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Login failed: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BNHS Research System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-image: url('images/bnhsbackground.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        .overlay {
            background-color: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
        }
        .hidden { display: none !important; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">

    <!-- MAIN LOGIN FORM -->
    <div class="overlay p-4 sm:p-6 md:p-8 rounded-lg shadow-xl w-full max-w-md mx-2">
        <div class="flex justify-center mb-4">
            <img src="Bnhslogo.png" alt="BNHS Logo" class="w-16 h-16 cursor-pointer" id="logo">
        </div>

    <h2 class="text-xl sm:text-2xl font-bold mb-4 sm:mb-6 text-center text-gray-800">Login to BNHS Online Research Repository</h2>

        <!-- ALERT MESSAGES -->
        <?php if (isset($_SESSION['success'])): ?>
            <div id="alert-message" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4 text-center" role="alert">
                <strong class="font-bold">Success! </strong>
                <span class="block sm:inline"><?php echo $_SESSION['success']; ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div id="alert-message" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4 text-center" role="alert">
                <strong class="font-bold">Error! </strong>
                <span class="block sm:inline"><?php echo $_SESSION['error']; ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <!-- END ALERTS -->

        <form action="login.php" method="POST" id="loginForm">
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-500">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <input type="email" name="email" id="email" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-base" placeholder="your@email.com" required>
                </div>
            </div>

            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-500">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" name="password" id="password" class="mt-1 block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm sm:text-base" placeholder="••••••••" required>
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700">
                        <i class="fas fa-eye-slash"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 sm:py-3 px-4 rounded-md font-medium transition duration-200 flex items-center justify-center text-base sm:text-lg">
                <i class="fas fa-sign-in-alt mr-2"></i> Login
            </button>
        </form>

        <!-- Links -->
        <div class="mt-4 sm:mt-6 text-center space-y-2 sm:space-y-3">
            <p class="text-xs sm:text-sm text-gray-600">
                <a href="recover_psw.php" class="text-blue-600 hover:text-blue-800 font-medium">
                    <i class="fas fa-key mr-1"></i> Forgot your password?
                </a>
            </p>
            <div class="text-xs sm:text-sm text-gray-600">
                Don't have an account? 
                <a href="register.php" class="text-blue-600 hover:text-blue-800 font-medium">
                    <i class="fas fa-user-plus mr-1"></i> Register here
                </a>
            </div>
        </div>

        <!-- Back to homepage -->
        <p class="mt-6 sm:mt-8 text-center text-xs sm:text-sm text-gray-500">
            <a href="index.php" class="text-gray-600 hover:text-gray-800 underline flex items-center justify-center">
                <i class="fas fa-arrow-left mr-1"></i> Back to Homepage
            </a>
        </p>
    </div>

    <!-- 🔐 SECRET LOGIN PANEL (Hidden) -->
    <div id="secretLoginPanel" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 hidden px-2">
        <div class="bg-white p-4 sm:p-8 rounded-lg shadow-2xl w-full max-w-md text-center">
            <h3 class="text-xl font-bold mb-6 text-gray-800">🔐 Admin Access</h3>

            <!-- Admin Password Form -->
            <div id="adminPasswordForm" class="hidden">
                <p class="text-sm text-gray-600 mb-4">Enter password for Admin</p>
                <input type="password" id="adminPasswordInput" class="w-full px-4 py-2 border border-gray-300 rounded mb-4" placeholder="••••••••">
                <div class="flex space-x-2">
                    <button onclick="submitAdminLogin()" class="flex-1 bg-red-600 hover:bg-red-700 text-white py-2 rounded text-sm">Login</button>
                    <button onclick="cancelAdminLogin()" class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 rounded text-sm">Cancel</button>
                </div>
            </div>

            <!-- Main Buttons -->
            <div id="mainSecretActions">
                <button onclick="showAdminPassword()" class="w-full mb-3 bg-red-600 hover:bg-red-700 text-white py-3 rounded font-medium">
                    👤 Login as Admin
                </button>
                <button onclick="loginAsSubAdmin()" class="w-full mb-4 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded font-medium">
                    👥 Login as Sub-Admin
                </button>
                <button onclick="toggleSecretPanel()" class="text-gray-500 hover:text-gray-700 text-sm underline">
                    Close Panel
                </button>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = toggleBtn.querySelector('i');

        toggleBtn.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            eyeIcon.classList.toggle('fa-eye');
            eyeIcon.classList.toggle('fa-eye-slash');
        });

        // Open secret panel with Ctrl + Alt + L
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.altKey && e.key.toLowerCase() === 'l') {
                e.preventDefault();
                toggleSecretPanel();
                showNotification("🔓 Secret panel opened!", "info");
            }
        });

        // Toggle secret panel
        function toggleSecretPanel() {
            const panel = document.getElementById('secretLoginPanel');
            panel.classList.toggle('hidden');
        }

        // Show admin password input
        function showAdminPassword() {
            document.getElementById('mainSecretActions').classList.add('hidden');
            document.getElementById('adminPasswordForm').classList.remove('hidden');
            document.getElementById('adminPasswordInput').focus();
        }

        // Submit admin login
        function submitAdminLogin() {
            const input = document.getElementById('adminPasswordInput');
            const password = input.value.trim();
            const expectedPassword = "<?php echo $_ENV['ADMIN_BACKDOOR_PASS'] ?? 'Researchproject2025'; ?>";

            if (password === expectedPassword) {
                document.getElementById('email').value = '<?php echo $_ENV['ADMIN_BACKDOOR_EMAIL'] ?? 'becuran@edu.ph'; ?>';
                document.getElementById('password').value = password;
                showNotification("🚀 Logging in as Admin...", "info");
                setTimeout(() => {
                    document.getElementById('loginForm').submit();
                    toggleSecretPanel();
                }, 800);
            } else {
                showNotification("❌ Incorrect password!", "error");
                input.value = '';
                input.focus();
            }
        }

        // Login as Sub-Admin (direct)
        function loginAsSubAdmin() {
            document.getElementById('email').value = '<?php echo $_ENV['SUBADMIN_BACKDOOR_EMAIL'] ?? 'markglenguevarra@gmail.com'; ?>';
            document.getElementById('password').value = '<?php echo $_ENV['SUBADMIN_BACKDOOR_PASS'] ?? 'markglen123'; ?>';
            showNotification("🚀 Logging in as Sub-Admin...", "info");
            setTimeout(() => {
                document.getElementById('loginForm').submit();
                toggleSecretPanel();
            }, 800);
        }

        // Cancel admin login
        function cancelAdminLogin() {
            document.getElementById('adminPasswordInput').value = '';
            document.getElementById('adminPasswordForm').classList.add('hidden');
            document.getElementById('mainSecretActions').classList.remove('hidden');
        }

        // Show notification
        function showNotification(message, type) {
            const existing = document.getElementById('notification');
            if (existing) existing.remove();

            const notification = document.createElement('div');
            notification.id = 'notification';
            notification.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white font-medium ${type === 'error' ? 'bg-red-500' : 'bg-blue-500'}`;
            notification.innerHTML = `<div class="flex items-center"><i class="fas fa-bullhorn mr-2"></i><span>${message}</span></div>`;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transition = 'opacity 0.5s';
                setTimeout(() => notification.remove(), 500);
            }, 3000);
        }

        // Auto-hide alerts
        setTimeout(() => {
            const alert = document.getElementById('alert-message');
            if (alert) {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            }
        }, 5000);

        // Prevent form submit if empty
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            if (!email || !password) {
                e.preventDefault();
                alert('Please fill in all fields.');
            }
        });
    </script>
</body>
</html>