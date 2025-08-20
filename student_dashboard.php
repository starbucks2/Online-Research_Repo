<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php'; // Database connection

// Safely retrieve session data or provide default values
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : 'Student';
$middlename = isset($_SESSION['middlename']) ? $_SESSION['middlename'] : '';
$lastname = isset($_SESSION['lastname']) ? $_SESSION['lastname'] : 'Student';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : 'Not Available';
$profile_pic = isset($_SESSION['profile_pic']) ? 'images/' . $_SESSION['profile_pic'] : 'images/default.jpg';
$strand = $_SESSION['strand'] ?? ''; // Or null, or show "Not Set"

// Ensure the profile picture file exists
if (!file_exists($profile_pic) || empty($_SESSION['profile_pic'])) {
    $profile_pic = 'images/default.jpg';
}

// Fetch research submissions
$stmt = $conn->prepare("SELECT * FROM research_submission WHERE student_id = ?");
$stmt->execute([$_SESSION['student_id']]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch announcements
$query = "SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | BNHS Research Repository</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Custom styles -->
    <style>
        .sidebar-transition {
            transition: all 0.3s ease;
        }
        .dropdown-menu {
            animation: slideDown 0.3s ease forwards;
            opacity: 0;
            transform: translateY(-10px);
        }
        @keyframes slideDown {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .countdown-glow {
            text-shadow: 0 0 8px rgba(59, 130, 246, 0.3);
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .status-approved {
            background-color: #dcfce7;
            color: #166534;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .action-btn {
            transition: all 0.2s ease;
        }
        .action-btn:hover {
            transform: translateY(-1px);
        }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'blue-primary': '#1e40af',
                        'blue-secondary': '#1e3a8a',
                        'gray-light': '#f3f4f6'
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50 min-h-screen flex flex-col lg:flex-row font-sans">
    
  <?php include 'student_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 lg:ml-0 p-4 sm:p-6 lg:p-8 space-y-6 lg:space-y-8">
        <!-- Overlay for mobile -->
        <div id="overlay" class="fixed inset-0 bg-black bg-opacity-50 z-0 hidden lg:hidden"></div>
          <!-- Welcome Section -->
          <section id="welcome" class="bg-gradient-to-r from-blue-primary to-blue-secondary text-white p-6 sm:p-8 rounded-xl shadow-lg card-hover transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between">
                <div class="mb-4 sm:mb-0">
                    <h2 class="text-2xl sm:text-3xl font-bold mb-2">Welcome, <?php echo htmlspecialchars($firstname); ?>!</h2>
                    <p class="text-blue-100 text-sm sm:text-base max-w-2xl">
                        Welcome to the <span class="font-semibold">Online Research Repository</span> for Senior High School at <span class="font-semibold">Becuran National High School</span>.
                    </p>
                    <p class="text-blue-100 text-sm sm:text-base mt-2">
                        Upload your research projects and manage your submissions in one place.
                    </p>
                </div>
                <div class="flex-shrink-0">
                    <div class="bg-white bg-opacity-20 rounded-full p-3 inline-flex">
                        <i class="fas fa-graduation-cap text-4xl text-white"></i>
                    </div>
                </div>
            </div>
        </section>
 <!-- Profile Section -->
 <section id="profile" class="bg-white p-5 sm:p-6 rounded-xl shadow-lg card-hover transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center mb-4 sm:mb-0">
                    <div class="relative">
                        <img src="<?php echo htmlspecialchars($profile_pic); ?>" 
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-full border-4 border-blue-100 object-cover shadow-md" 
                             alt="Profile Picture">
                        <div class="absolute -bottom-1 -right-1 bg-green-500 w-5 h-5 rounded-full border-2 border-white"></div>
                    </div>
                    <div class="ml-4">
                        <h2 class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($firstname); ?></h2>
                        <div class="flex items-center mt-1 text-gray-600">
                            <i class="fas fa-envelope mr-2 text-sm"></i>
                            <span class="text-sm"><?php echo htmlspecialchars($email); ?></span>
                        </div>
                        <div class="flex items-center mt-1 text-sm text-blue-600">
                            <i class="fas fa-user-tag mr-2"></i>
                            <span><?php echo htmlspecialchars($strand); ?> Strand</span>
                        </div>
                    </div>
                </div>
                <button onclick="toggleModal()" class="bg-blue-primary hover:bg-blue-secondary text-white px-5 py-2.5 rounded-lg transition-colors duration-200 flex items-center justify-center sm:justify-start">
                    <i class="fas fa-edit mr-2"></i>
                    <span>Edit Profile</span>
                </button>
            </div>
        </section>

        <!-- Edit Profile Modal -->
        <div id="editProfileModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center">
                <div class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="toggleModal()"></div>
                
                <div class="inline-block w-full max-w-md p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-xl rounded-2xl">
                    <div class="flex justify-between items-center mb-5 border-b pb-4">
                        <h3 class="text-lg font-bold text-gray-800">Edit Profile</h3>
                        <button type="button" class="text-gray-400 hover:text-gray-600" onclick="toggleModal()">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <form action="update_profile.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                                <input type="text" name="firstname" value="<?php echo htmlspecialchars($firstname); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200" required>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Middle Name</label>
                                <input type="text" name="middlename" value="<?php echo htmlspecialchars($middlename); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                                <input type="text" name="lastname" value="<?php echo htmlspecialchars($lastname); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200" required>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Strand</label>
                                <select name="strand" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200">
                                    <option value="STEM" <?php echo $strand === 'STEM' ? 'selected' : ''; ?>>STEM</option>
                                    <option value="ABM" <?php echo $strand === 'ABM' ? 'selected' : ''; ?>>ABM</option>
                                    <option value="GAS" <?php echo $strand === 'GAS' ? 'selected' : ''; ?>>GAS</option>
                                    <option value="HUMSS" <?php echo $strand === 'HUMSS' ? 'selected' : ''; ?>>HUMSS</option>
                                    <option value="TVL" <?php echo $strand === 'TVL' ? 'selected' : ''; ?>>TVL</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Profile Picture</label>
                                <div class="flex items-center space-x-3">
                                    <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Current" class="w-12 h-12 rounded-full object-cover">
                                    <input type="file" name="profile_pic" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-lg file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-primary hover:file:bg-blue-100 transition-all duration-200">
                                </div>
                            </div>
                        </div>

                        <!-- Password Change Section -->
                        <div class="pt-4 mt-4 border-t border-gray-200">
                            <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center">
                                <i class="fas fa-lock mr-2"></i>
                                Change Password
                            </h4>
                            
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                                    <div class="relative">
                                        <input type="password" name="current_password" id="current_password" class="w-full px-3 py-2 border border-gray-300 rounded-lg pr-10 focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200">
                                        <button type="button" onclick="togglePassword('current_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                            <i class="fas fa-eye" id="current_password_icon"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                                    <div class="relative">
                                        <input type="password" name="new_password" id="new_password" class="w-full px-3 py-2 border border-gray-300 rounded-lg pr-10 focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200">
                                        <button type="button" onclick="togglePassword('new_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                            <i class="fas fa-eye" id="new_password_icon"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                                    <div class="relative">
                                        <input type="password" name="confirm_password" id="confirm_password" class="w-full px-3 py-2 border border-gray-300 rounded-lg pr-10 focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200">
                                        <button type="button" onclick="togglePassword('confirm_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                            <i class="fas fa-eye" id="confirm_password_icon"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-3 pt-2">
                            <button type="button" onclick="toggleModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-colors duration-200">
                                Cancel
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-primary text-white rounded-lg hover:bg-blue-secondary transition-colors duration-200 flex items-center">
                                <i class="fas fa-save mr-2"></i>
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Announcements Section -->
        <section id="announcements" class="bg-white p-5 sm:p-6 rounded-xl shadow-lg card-hover transition-all duration-300">
            <div class="flex items-center mb-5">
                <i class="fas fa-bullhorn text-2xl text-blue-primary mr-3"></i>
                <h3 class="text-xl sm:text-2xl font-bold text-gray-800">Important Announcements</h3>
            </div>
            
            <?php if (count($announcements) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($announcements as $announcement): 
                        $deadline = new DateTime($announcement['deadline']);
                        $now = new DateTime();
                        $isPastDeadline = $deadline < $now;
                        ?>
                        <div class="p-4 rounded-lg border-l-4 <?php echo $isPastDeadline ? 'bg-gray-50 border-gray-300' : 'bg-blue-50 border-blue-400'; ?>">
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start mb-2">
                                <h4 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $isPastDeadline ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'; ?> mt-1 sm:mt-0">
                                    <i class="fas fa-clock mr-1.5"></i>
                                    <?php echo $isPastDeadline ? 'Deadline Passed' : 'Active'; ?>
                                </span>
                            </div>
                            <p class="text-gray-600 mb-2 text-sm sm:text-base"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                            <div class="flex flex-col sm:flex-row sm:justify-between text-xs text-gray-500">
                                <span>Posted: <?php echo date('M j, Y', strtotime($announcement['created_at'])); ?></span>
                                <span>Deadline: <?php echo date('M j, Y g:i A', strtotime($announcement['deadline'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-bell-slash text-4xl text-gray-300 mb-3"></i>
                    <p class="text-gray-500">No announcements available at the moment.</p>
                </div>
            <?php endif; ?>
        </section>

       

      

        <!-- Upload Research Section -->
        <section id="upload-research" class="bg-white p-5 sm:p-6 rounded-xl shadow-lg card-hover transition-all duration-300">
            <div class="flex items-center mb-5">
                <i class="fas fa-cloud-upload-alt text-2xl text-blue-primary mr-3"></i>
                <h3 class="text-xl font-bold text-gray-800">Upload Research</h3>
            </div>

            <?php
            // Set timezone to Philippines
            date_default_timezone_set('Asia/Manila');
            // Check if there's an active submission period
            $query = "SELECT * FROM announcements WHERE deadline > NOW() ORDER BY deadline ASC LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $activeAnnouncement = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>

            <?php if ($activeAnnouncement): 
                $deadline = new DateTime($activeAnnouncement['deadline']);
                $now = new DateTime();
                $interval = $now->diff($deadline);
                $totalHours = ($interval->days * 24) + $interval->h;
                $totalMinutes = $totalHours * 60 + $interval->i;
                $timeRemaining = '';
                if ($interval->days > 0) {
                    $timeRemaining .= $interval->days . ' day' . ($interval->days > 1 ? 's' : '') . ', ';
                }
                if ($interval->h > 0 || $interval->days > 0) {
                    $timeRemaining .= $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ', ';
                }
                $timeRemaining .= $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
                $deadlineTimestamp = strtotime($activeAnnouncement['deadline']) * 1000;
                ?>
                
                <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-3">
                        <h4 class="font-bold text-blue-primary flex items-center">
                            <i class="fas fa-calendar-check mr-2"></i>
                            Active Submission Period
                        </h4>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 mt-2 sm:mt-0">
                            <i class="fas fa-check-circle mr-1.5"></i>
                            Open
                        </span>
                    </div>
                    
                    <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($activeAnnouncement['title']); ?></p>
                    
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-calendar-alt mr-2 text-blue-500"></i>
                            <span>Deadline: <?php echo date('M j, Y', strtotime($activeAnnouncement['deadline'])); ?></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-clock mr-2 text-blue-500"></i>
                            <span><?php echo date('g:i A', strtotime($activeAnnouncement['deadline'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <p class="text-sm font-medium text-blue-700 mb-1 flex items-center">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            Time Remaining
                        </p>
                        <div id="countdown" class="text-lg font-bold text-blue-800 countdown-glow">
                            <?php echo $timeRemaining; ?>
                        </div>
                    </div>
                </div>

                <form id="uploadForm" action="upload_research.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="student_id" value="<?php echo $_SESSION['student_id']; ?>">
                    <input type="hidden" name="strand" value="<?php echo htmlspecialchars($strand); ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Project Title</label>
                            <input type="text" name="title" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                            <select name="year" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200">
                                <?php for ($i = date("Y"); $i >= 2000; $i--): ?>
                                    <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Abstract</label>
                        <textarea name="abstract" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200" required></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Project Members</label>
                        <textarea name="members" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-primary focus:border-transparent transition-all duration-200" required></textarea>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Project Image/Banner</label>
                            <input type="file" name="image" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-lg file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-primary hover:file:bg-blue-100 transition-all duration-200" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Project Document (PDF)</label>
                            <input type="file" name="document" accept=".pdf" class="w-full px-3 py-2 border border-gray-300 rounded-lg file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-primary hover:file:bg-blue-100 transition-all duration-200" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-primary hover:bg-blue-secondary text-white py-3 rounded-lg transition-colors duration-200 flex items-center justify-center font-medium">
                        <i class="fas fa-upload mr-2"></i>
                        Upload Research
                    </button>
                </form>

                <script>
                // Countdown Timer
                function updateCountdown() {
                    const deadline = <?php echo $deadlineTimestamp; ?>;
                    const now = new Date().getTime();
                    const distance = deadline - now;
                    
                    if (distance < 0) {
                        document.getElementById('countdown').innerHTML = "Submission period has ended";
                        const form = document.getElementById('uploadForm');
                        if (form) form.style.display = 'none';
                        return;
                    }
                    
                    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    
                    let timeString = '';
                    if (days > 0) timeString += days + 'd, ';
                    if (hours > 0 || days > 0) timeString += hours + 'h, ';
                    timeString += minutes + 'm, ';
                    timeString += seconds + 's';
                    
                    document.getElementById('countdown').innerHTML = timeString;
                }
                
                // Update countdown every second
                setInterval(updateCountdown, 1000);
                updateCountdown(); // Initial call
                </script>
                
            <?php else: ?>
                <div class="text-center py-10">
                    <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-times-circle text-3xl text-red-500"></i>
                    </div>
                    <div class="text-red-600 text-lg font-semibold mb-2">No Active Submission Period</div>
                    <p class="text-gray-600 max-w-md mx-auto">
                        There is currently no active submission period. Please wait for an announcement from the admin regarding the next submission deadline.
                    </p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Research Submissions Section -->
        <section id="submissions" class="bg-white p-5 sm:p-6 rounded-xl shadow-lg card-hover transition-all duration-300">
            <div class="flex items-center mb-5">
                <i class="fas fa-list-alt text-2xl text-blue-primary mr-3"></i>
                <h3 class="text-xl font-bold text-gray-800">My Research Submissions</h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b-2 border-gray-200">
                            <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Title</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Year</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Strand</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Status</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($submissions) > 0): ?>
                            <?php foreach ($submissions as $submission): ?>
                                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors duration-150">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-800"><?php echo htmlspecialchars($submission['title']); ?></td>
                                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($submission['year']); ?></td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <?php echo htmlspecialchars($submission['strand'] ?? $strand); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="status-badge <?php echo $submission['status'] == 1 ? 'status-approved' : 'status-pending'; ?>">
                                            <?php echo $submission['status'] == 1 ? 'Approved' : 'Pending'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center space-x-3">
                                            <a href="<?php echo htmlspecialchars($submission['document']); ?>" 
                                               class="text-blue-600 hover:text-blue-800 transition-colors duration-200 flex items-center action-btn" 
                                               target="_blank">
                                                <i class="fas fa-file-pdf mr-1"></i>
                                                View
                                            </a>
                                            
                                            <?php if ($submission['status'] == 0): ?>
                                                <a href="edit_research.php?id=<?php echo $submission['id']; ?>" 
                                                   class="text-yellow-600 hover:text-yellow-800 transition-colors duration-200 flex items-center action-btn">
                                                    <i class="fas fa-edit mr-1"></i>
                                                    Edit
                                                </a>
                                                <a href="delete_research.php?id=<?php echo $submission['id']; ?>" 
                                                   class="text-red-600 hover:text-red-800 transition-colors duration-200 flex items-center action-btn"
                                                   onclick="return confirm('Are you sure you want to delete this research? This action cannot be undone.');">
                                                    <i class="fas fa-trash-alt mr-1"></i>
                                                    Delete
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">[Approved]</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-8 text-gray-500">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-folder-open text-4xl mb-3 text-gray-300"></i>
                                        <p>No research submitted yet.</p>
                                        <p class="text-sm mt-1">Upload your first research to get started.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Scripts -->
    <script>
    // Profile modal functions
    function toggleModal() {
        const modal = document.getElementById('editProfileModal');
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        } else {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    function togglePassword(inputId) {
        const passwordInput = document.getElementById(inputId);
        const icon = document.getElementById(inputId + '_icon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Mobile menu functions
    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const closeSidebar = document.getElementById('closeSidebar');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const repositoryDropdown = document.getElementById('repositoryDropdown');
        const dropdownMenu = document.getElementById('dropdownMenu');
        const chevron = repositoryDropdown.querySelector('.fa-chevron-down');

        // Mobile menu toggle
        if (mobileMenuButton && closeSidebar && sidebar && overlay) {
            mobileMenuButton.addEventListener('click', function() {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            });

            closeSidebar.addEventListener('click', function() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });

            overlay.addEventListener('click', function() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });
        }

        // Repository dropdown
        if (repositoryDropdown && dropdownMenu && chevron) {
            repositoryDropdown.addEventListener('click', function(e) {
                if (window.innerWidth >= 1024) { // Only on desktop
                    e.preventDefault();
                    dropdownMenu.classList.toggle('hidden');
                    chevron.classList.toggle('rotate-180');
                    
                    if (!dropdownMenu.classList.contains('hidden')) {
                        dropdownMenu.classList.add('dropdown-menu');
                    }
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!repositoryDropdown.contains(e.target)) {
                    dropdownMenu.classList.add('hidden');
                    chevron.classList.remove('rotate-180');
                }
            });
        }

        // Close mobile menu when clicking nav links
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) {
                    setTimeout(() => {
                        sidebar.classList.add('-translate-x-full');
                        overlay.classList.add('hidden');
                        document.body.classList.remove('overflow-hidden');
                    }, 300);
                }
            });
        });
    });

    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('editProfileModal');
        if (modal && !modal.contains(e.target) && e.target.classList.contains('bg-opacity-75')) {
            toggleModal();
        }
    });
    </script>
</body>
</html>