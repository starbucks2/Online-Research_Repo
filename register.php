<?php
session_start();
include 'db.php'; // Ensure this file initializes $conn

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname']);
    $middlename = trim($_POST['middlename']); // New field
    $lastname = trim($_POST['lastname']);
    $suffix = trim($_POST['suffix']); // New field
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password']; // New field
    $lrn = trim($_POST['lrn']);
    $grade = $_POST['grade'];
    $strand = $_POST['strand'];

    // Profile picture upload
    $profilePic = $_FILES['profile_pic'];
    $profilePicName = time() . '_' . basename($profilePic['name']);
    $targetDir = 'images/';
    $targetFile = $targetDir . $profilePicName;

    if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($lrn) || empty($grade) || empty($strand)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: register.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format.";
        header("Location: register.php");
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: register.php");
        exit();
    }

    try {
        $stmt = $conn->prepare("SELECT * FROM students WHERE email = ? OR lrn = ?");
        $stmt->execute([$email, $lrn]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "Email or LRN already exists.";
            header("Location: register.php");
            exit();
        }

        if (!preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password) || !preg_match('/[\W]/', $password)) {
            $_SESSION['error'] = "Password must contain at least one uppercase letter, one number, and one special character.";
            header("Location: register.php");
            exit();
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        if (move_uploaded_file($profilePic['tmp_name'], $targetFile)) {
            // Insert student with is_verified set to 0
            $stmt = $conn->prepare("INSERT INTO students (firstname, middlename, lastname, suffix, email, password, lrn, grade, strand, profile_pic, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$firstname, $middlename, $lastname, $suffix, $email, $hashed_password, $lrn, $grade, $strand, $profilePicName, 0]);

            $_SESSION['success'] = "Registration successful! Please wait for the admin to verify your account.";
            header("Location: login.php"); // ✅ Redirect directly to login page after successful registration
            exit();
        } else {
            $_SESSION['error'] = "Failed to upload profile picture.";
            header("Location: register.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Registration failed: " . $e->getMessage();
        header("Location: register.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Students</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-image: url('images/bnhsbackground.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        .glass {
            background: rgba(255,255,255,0.6);
            box-shadow: 0 8px 32px 0 rgba(31,38,135,0.37);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 1.5rem;
            border: 1px solid rgba(255,255,255,0.18);
            animation: fadeIn 1s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .custom-file-input::-webkit-file-upload-button {
            visibility: hidden;
        }
        .custom-file-input::before {
            content: 'Choose Image';
            display: inline-block;
            background: #3b82f6;
            color: white;
            border-radius: 0.375rem;
            padding: 0.5rem 1rem;
            outline: none;
            white-space: nowrap;
            cursor: pointer;
            font-size: 0.95rem;
            margin-right: 1rem;
        }
        .custom-file-input:hover::before {
            background: #2563eb;
        }
        .custom-file-input:active::before {
            background: #1d4ed8;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="glass p-4 sm:p-8 md:p-10 w-full max-w-lg mx-2 sm:mx-auto shadow-2xl">
        <div class="flex flex-col items-center mb-4 sm:mb-6">
            <img src="Bnhslogo.png" alt="Logo" class="w-20 h-20 sm:w-24 sm:h-24 rounded-full border-4 border-blue-500 shadow-lg mb-2 animate-bounce-slow">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-blue-700 mb-1 tracking-tight text-center">Student Registration</h2>
            <p class="text-gray-600 text-center text-sm sm:text-base">Create your account to access the BNHS Research System</p>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <p class="text-green-600 text-center mb-4 animate-fade-in"> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?> </p>
        <?php elseif (isset($_SESSION['error'])): ?>
            <p class="text-red-600 text-center mb-4 animate-fade-in"> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?> </p>
        <?php endif; ?>

    <form action="register.php" method="POST" enctype="multipart/form-data" class="space-y-4 sm:space-y-5">
            <!-- Profile Picture -->
            <div class="mb-2">
                <label for="profile_pic" class="block text-sm font-medium text-gray-700 mb-1">Profile Picture</label>
                <input type="file" name="profile_pic" id="profile_pic" accept="image/*" class="custom-file-input w-full text-gray-700" required>
            </div>

            <!-- First Name & Last Name -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div class="relative">
                    <label for="firstname" class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                    <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-user"></i></span>
                    <input type="text" name="firstname" id="firstname" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
                </div>
                <div class="relative">
                    <label for="lastname" class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                    <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-user"></i></span>
                    <input type="text" name="lastname" id="lastname" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
                </div>
            </div>

            <!-- Middle Name & Suffix -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div class="relative">
                    <label for="middlename" class="block text-sm font-medium text-gray-700 mb-1">Middle Name (Optional)</label>
                    <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-user"></i></span>
                    <input type="text" name="middlename" id="middlename" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition">
                </div>
                <div class="relative">
                    <label for="suffix" class="block text-sm font-medium text-gray-700 mb-1">Suffix (Optional)</label>
                    <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-user-tag"></i></span>
                    <input type="text" name="suffix" id="suffix" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition">
                </div>
            </div>

                 <!-- LRN -->
            <div class="relative">
                <label for="lrn" class="block text-sm font-medium text-gray-700 mb-1">LRN</label>
                <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-id-card"></i></span>
                <input type="text" name="lrn" id="lrn" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
            </div>


            <!-- Email -->
            <div class="relative">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-envelope"></i></span>
                <input type="email" name="email" id="email" class="mt-1 block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
            </div>
           
            <!-- Password -->
            <div class="relative">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" id="password" class="mt-1 block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
                <button type="button" id="togglePassword" class="absolute top-1/2 right-3 -translate-y-1/2 flex items-center text-gray-500 hover:text-blue-600 focus:outline-none">
                    <i class="fas fa-eye-slash"></i>
                </button>
            </div>
            <!-- Password Strength Indicator -->
            <div id="password-strength-indicator" class="h-2 w-full bg-gray-200 rounded-full mt-2">
                <div id="password-strength-bar" class="h-full rounded-full transition-all" style="width: 0%;"></div>
            </div>
            <p id="password-strength-text" class="text-xs text-center mt-1"></p>

            <!-- Confirm Password -->
            <div class="relative">
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                <span class="absolute left-3 top-9 text-gray-400"><i class="fas fa-lock"></i></span>
                <input type="password" name="confirm_password" id="confirm_password" class="mt-1 block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
                <button type="button" id="toggleConfirmPassword" class="absolute top-1/2 right-3 -translate-y-1/2 flex items-center text-gray-500 hover:text-blue-600 focus:outline-none">
                    <i class="fas fa-eye-slash"></i>
                </button>
            </div>
            <p id="confirm-password-match" class="text-xs text-center mt-1"></p>

        

            <!-- Grade and Strand (Responsive Two-Column) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div>
                    <label for="grade" class="block text-sm font-medium text-gray-700 mb-1">Grade</label>
                    <select name="grade" id="grade" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
                        <option value="" disabled selected>Select Grade</option>
                        <option value="Grade 11">Grade 11</option>
                        <option value="Grade 12">Grade 12</option>
                    </select>
                </div>
                <div>
                    <label for="strand" class="block text-sm font-medium text-gray-700 mb-1">Strand</label>
                    <select name="strand" id="strand" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 transition" required>
                        <option value="" disabled selected>Select Strand</option>
                        <option value="STEM">STEM</option>
                        <option value="HUMSS">HUMSS</option>
                        <option value="TVL">TVL</option>
                        <option value="ABM">ABM</option>
                        <option value="GAS">GAS</option>
                    </select>
                </div>
            </div>

            <!-- Register Button -->
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 sm:py-3 px-4 rounded-md font-semibold text-base sm:text-lg shadow-md transition duration-200 flex items-center justify-center gap-2">
                <i class="fas fa-user-plus"></i> Register
            </button>
        </form>
        <p class="mt-4 sm:mt-6 text-center text-xs sm:text-sm text-gray-600">
            Have an account? <a href="login.php" class="text-blue-600 hover:text-blue-800 font-medium">Login here</a>.
        </p>
        <a href="index.php" class="mt-3 sm:mt-4 block text-center bg-green-500 text-white py-2 px-4 rounded-md hover:bg-green-600 transition text-xs sm:text-base">Back to Homepage</a>
    </div>

    <script>
        // Toggle password visibility for main password
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = toggleBtn.querySelector('i');
        toggleBtn.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            eyeIcon.classList.toggle('fa-eye');
            eyeIcon.classList.toggle('fa-eye-slash');
        });

        // Toggle password visibility for confirm password
        const toggleConfirmBtn = document.getElementById('toggleConfirmPassword');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const confirmEyeIcon = toggleConfirmBtn.querySelector('i');
        toggleConfirmBtn.addEventListener('click', function () {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            confirmEyeIcon.classList.toggle('fa-eye');
            confirmEyeIcon.classList.toggle('fa-eye-slash');
        });

        // Password match check
        const matchMsg = document.getElementById('confirm-password-match');
        function checkPasswordMatch() {
            if (!confirmPasswordInput.value) {
                matchMsg.textContent = '';
                matchMsg.className = 'text-xs text-center mt-1';
                return;
            }
            if (passwordInput.value === confirmPasswordInput.value) {
                matchMsg.textContent = '✔ Passwords match';
                matchMsg.className = 'text-xs text-center mt-1 text-green-600';
            } else {
                matchMsg.textContent = '✖ Passwords do not match';
                matchMsg.className = 'text-xs text-center mt-1 text-red-600';
            }
        }
        passwordInput.addEventListener('input', checkPasswordMatch);
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);

        // Password strength checker
        const strengthBar = document.getElementById('password-strength-bar');
        const strengthText = document.getElementById('password-strength-text');

        passwordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            let score = 0;
            if (password.length >= 8) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;

            let strength = {
                width: '0%',
                color: '',
                text: ''
            };

            switch (score) {
                case 0:
                case 1:
                    strength = { width: '20%', color: 'bg-red-500', text: 'Very Weak' };
                    break;
                case 2:
                    strength = { width: '40%', color: 'bg-orange-500', text: 'Weak' };
                    break;
                case 3:
                    strength = { width: '60%', color: 'bg-yellow-500', text: 'Medium' };
                    break;
                case 4:
                    strength = { width: '80%', color: 'bg-blue-500', text: 'Strong' };
                    break;
                case 5:
                    strength = { width: '100%', color: 'bg-green-500', text: 'Very Strong' };
                    break;
            }

            if (password.length === 0) {
                strength = { width: '0%', color: '', text: '' };
            }

            strengthBar.style.width = strength.width;
            strengthBar.className = `h-full rounded-full transition-all ${strength.color}`;
            strengthText.textContent = strength.text;
        });
    </script>
</body>
</html>