<?php
session_start();
include 'db.php';


// Check if sub-admin is logged in
if (!isset($_SESSION['subadmin_id'])) {
    $_SESSION['error'] = "You must be logged in as a sub-admin.";
    header("Location: login.php");
    exit();
}

// Get sub-admin permissions
$permissions = json_decode($_SESSION['permissions'] ?? '[]', true);
$can_approve_research = in_array('approve_research', $permissions);
$can_verify_students = in_array('verify_students', $permissions);
$can_manage_repository = in_array('manage_repository', $permissions);
$can_manage_announcements = in_array('manage_announcements', $permissions);
$can_upload_research = in_array('upload_research', $permissions);

// Initialize variables
$verified_students = 0;
$total_students = 0;
$total_submissions = 0;
$recent_research = [];
$research_stats = ['approved' => 0, 'pending' => 0];

try {
    // Research Stats
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM research_submission GROUP BY status");
    $stmt->execute();
    $raw_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $research_stats = [
        'approved' => $raw_stats[1] ?? 0,
        'pending' => $raw_stats[0] ?? 0
    ];
    $total_submissions = array_sum($research_stats);

    // Get recent research submissions
    $stmt = $conn->prepare("SELECT rs.title, COALESCE(CONCAT(s.firstname, ' ', s.lastname), 'Admin/Sub-Admin Upload') AS author, rs.submission_date, rs.status FROM research_submission rs LEFT JOIN students s ON rs.student_id = s.student_id ORDER BY rs.submission_date DESC LIMIT 5");
    $stmt->execute();
    $recent_research = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Student verification stats
    $stmt = $conn->prepare("SELECT COUNT(*) FROM students");
    $stmt->execute();
    $total_students = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM students WHERE is_verified = 1");
    $stmt->execute();
    $verified_students = $stmt->fetchColumn();

} catch (PDOException $e) {
    $error_message = "Error fetching analytics: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Adviser Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .permission-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .permission-disabled:hover {
            transform: none;
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen flex">
    <!-- Sidebar -->
    <?php include 'subadmin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-4 sm:p-6 md:p-8">
        <?php if (!empty($_SESSION['success'])): ?>
            <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-800 rounded-lg flex items-center justify-between" id="successAlert">
                <div>
                    <i class="fas fa-check-circle mr-2"></i>
                    <span><?= htmlspecialchars($_SESSION['success']); ?></span>
                </div>
                <button onclick="document.getElementById('successAlert').style.display='none'" class="ml-4 text-green-700 hover:text-green-900">&times;</button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <!-- Header -->
        <header class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 mb-8 border border-gray-200 dark:border-gray-700">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                <div>
                    <h1 class="text-4xl font-extrabold text-blue-900 dark:text-blue-200 flex items-center">
                        <i class="fas fa-user-tie mr-3"></i> Research Adviser Dashboard
                    </h1>
                    <p class="text-lg text-gray-700 dark:text-gray-300 mt-2">
                        Welcome back, <?= htmlspecialchars($_SESSION['fullname']) ?>
                    </p>
                </div>
                
                <!-- No Dark Mode Toggle -->
            </div>
        </header>

        <!-- Sub-Admin Profile Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-4 sm:p-6 mb-8 border border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center w-full sm:w-auto">
                <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mr-4 overflow-hidden">
                    <i class="fas fa-user-shield text-2xl text-gray-500"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Signed in as</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($_SESSION['fullname']) ?></p>
                    <p class="text-sm text-gray-600 dark:text-gray-300">Sub-Admin</p>
                </div>
            </div>
            <div class="flex items-center space-x-2 sm:space-x-4 mt-4 sm:mt-0 w-full sm:w-auto">
                <button onclick="openSubadminProfile()" class="w-full sm:w-auto px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">Edit Profile</button>
            </div>
        </div>

        <!-- Quick Actions & Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6 lg:gap-8 mb-8">
            <!-- Permissions Summary -->
            <div class="lg:col-span-1 bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                <h3 class="text-xl font-bold text-blue-900 dark:text-blue-200 mb-4 flex items-center">
                    <i class="fas fa-shield-alt mr-2"></i> Your Permissions
                </h3>
                <div class="space-y-3">
                    <div class="flex items-center <?= !$can_approve_research ? 'opacity-60' : '' ?>">
                        <div class="w-4 h-4 mr-3 <?= $can_approve_research ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' ?> rounded flex items-center justify-center">
                            <i class="fas <?= $can_approve_research ? 'fa-check' : 'fa-times' ?> text-white text-xs"></i>
                        </div>
                        <span>Approve Research</span>
                    </div>
                    
                    <div class="flex items-center <?= !$can_verify_students ? 'opacity-60' : '' ?>">
                        <div class="w-4 h-4 mr-3 <?= $can_verify_students ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' ?> rounded flex items-center justify-center">
                            <i class="fas <?= $can_verify_students ? 'fa-check' : 'fa-times' ?> text-white text-xs"></i>
                        </div>
                        <span>Verify Students</span>
                    </div>
                    
                    <div class="flex items-center <?= !$can_manage_repository ? 'opacity-60' : '' ?>">
                        <div class="w-4 h-4 mr-3 <?= $can_manage_repository ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' ?> rounded flex items-center justify-center">
                            <i class="fas <?= $can_manage_repository ? 'fa-check' : 'fa-times' ?> text-white text-xs"></i>
                        </div>
                        <span>Manage Repository</span>
                    </div>
                    <div class="flex items-center <?= !$can_manage_announcements ? 'opacity-60' : '' ?>">
                        <div class="w-4 h-4 mr-3 <?= $can_manage_announcements ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' ?> rounded flex items-center justify-center">
                            <i class="fas <?= $can_manage_announcements ? 'fa-check' : 'fa-times' ?> text-white text-xs"></i>
                        </div>
                        <span>Manage Announcements</span>
                    </div>
                    <div class="flex items-center <?= !$can_upload_research ? 'opacity-60' : '' ?>">
                        <div class="w-4 h-4 mr-3 <?= $can_upload_research ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' ?> rounded flex items-center justify-center">
                            <i class="fas <?= $can_upload_research ? 'fa-check' : 'fa-times' ?> text-white text-xs"></i>
                        </div>
                        <span>Upload Research</span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Research Approvals -->
                <a href="research_approvals.php" class="block p-6 rounded-xl shadow hover:shadow-xl transition-all duration-300 card-hover text-center <?= $can_approve_research ? 'bg-gradient-to-br from-green-500 to-green-700 dark:from-green-600 dark:to-green-800 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 permission-disabled' ?>">
                    <i class="fas fa-file-alt text-3xl mb-3"></i>
                    <h4 class="font-bold text-lg">Research Approvals</h4>
                    <p class="<?= $can_approve_research ? 'text-green-100' : '' ?> text-sm mt-1"><?= $can_approve_research ? 'Review pending submissions' : 'No permission' ?></p>
                </a>
                
                <!-- Manage Students -->
                <a href="verify_students.php" class="block p-6 rounded-xl shadow hover:shadow-xl transition-all duration-300 card-hover text-center <?= $can_verify_students ? 'bg-gradient-to-br from-blue-500 to-blue-700 dark:from-blue-600 dark:to-blue-800 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400 permission-disabled' ?>">
                    <i class="fas fa-users text-3xl mb-3"></i>
                    <h4 class="font-bold text-lg">Manage Students</h4>
                    <p class="<?= $can_verify_students ? 'text-blue-100' : '' ?> text-sm mt-1"><?= $can_verify_students ? 'Verify student accounts' : 'No permission' ?></p>
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-8">
            <!-- Total Students -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-md p-6 flex justify-between items-center card-hover">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">TOTAL STUDENTS</p>
                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400"><?= $total_students ?></p>
                </div>
                <i class="fas fa-users text-4xl text-blue-500 dark:text-blue-400"></i>
            </div>

            <!-- Verified Students -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-md p-6 flex justify-between items-center card-hover">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">VERIFIED</p>
                    <p class="text-3xl font-bold text-green-600 dark:text-green-400"><?= $verified_students ?></p>
                </div>
                <i class="fas fa-user-check text-4xl text-green-500 dark:text-green-400"></i>
            </div>

            <!-- Total Submissions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-md p-6 flex justify-between items-center card-hover">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">TOTAL SUBMISSIONS</p>
                    <p class="text-3xl font-bold text-purple-600 dark:text-purple-400"><?= $total_submissions ?></p>
                </div>
                <i class="fas fa-file-alt text-4xl text-purple-500 dark:text-purple-400"></i>
            </div>

            <!-- Approved Research -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-md p-6 flex justify-between items-center card-hover">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">APPROVED</p>
                    <p class="text-3xl font-bold text-orange-600 dark:text-orange-400"><?= $research_stats['approved'] ?></p>
                </div>
                <div class="bg-orange-500 p-2 rounded-full">
                    <i class="fas fa-check text-2xl text-white"></i>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-8 mb-8">
            <!-- Research Status Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border border-gray-200 dark:border-gray-700 flex flex-col items-center justify-center min-h-[350px]">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Research Status</h2>
                <div class="w-full flex justify-center">
                    <canvas id="researchStatusChart" height="220" style="max-width:320px;"></canvas>
                </div>
            </div>

            <!-- Recent Research Submissions -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border border-gray-200 dark:border-gray-700 flex flex-col min-h-[350px]">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Recent Research Submissions</h2>
                <div class="space-y-4 overflow-y-auto max-h-72 pr-2 flex-grow">
                    <?php if (empty($recent_research)): ?>
                        <div class="flex flex-col items-center justify-center h-full text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-box-open text-4xl mb-3"></i>
                            <p>No recent submissions found.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_research as $research): ?>
                            <div class="flex items-start border-b border-gray-200 dark:border-gray-700 pb-4 last:border-b-0">
                                <div class="mr-3 mt-1">
                                    <i class="fas fa-file-alt text-blue-500 dark:text-blue-400"></i>
                                </div>
                                <div>
                                    <h3 class="font-medium text-gray-900 dark:text-white text-base"><?= htmlspecialchars($research['title']) ?></h3>
                                    <p class="text-xs text-gray-600 dark:text-gray-400 mb-1">by <?= htmlspecialchars($research['author']) ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-500 mb-1"><?= date('M j, Y', strtotime($research['submission_date'])) ?></p>
                                    <span class="inline-block mt-1 px-2 py-1 text-xs rounded-full 
                                        <?= $research['status'] == 1 ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' ?>">
                                        <?= $research['status'] == 1 ? 'Approved' : 'Pending' ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            const isDarkMode = document.documentElement.classList.contains('dark');
            const legendColor = isDarkMode ? '#E5E7EB' : '#1F2937'; // gray-200 for dark, gray-800 for light

            // Research Status Chart
            const researchStatusCtx = document.getElementById('researchStatusChart').getContext('2d');
            const researchStatusChart = new Chart(researchStatusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Approved', 'Pending'],
                    datasets: [{
                        data: [<?= $research_stats['approved'] ?>, <?= $research_stats['pending'] ?>],
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.7)', // green-500
                            'rgba(234, 179, 8, 0.7)'  // yellow-500
                        ],
                        borderColor: [
                            'rgba(16, 185, 129, 1)',
                            'rgba(234, 179, 8, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: legendColor
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .permission-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .permission-disabled:hover {
            transform: none;
        }
    </style>

    <!-- Sub-Admin Edit Profile Modal -->
    <div id="subadminProfileModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-2 sm:px-4">
            <div class="fixed inset-0 bg-black bg-opacity-50" onclick="closeSubadminProfile()"></div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg p-4 sm:p-6 relative mx-auto">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Profile</h3>
                    <button onclick="closeSubadminProfile()" class="text-gray-500 hover:text-gray-700">&times;</button>
                </div>
                <form action="update_subadmin.php" method="POST" id="subadminProfileForm">
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="text-sm text-gray-600">Full Name</label>
                            <input type="text" name="fullname" value="<?= htmlspecialchars($_SESSION['fullname']) ?>" class="w-full px-3 py-2 border rounded-md" required>
                        </div>

                        <!-- Current Password with toggle -->
                        <div>
                            <label class="text-sm text-gray-600">Current Password (required to change password)</label>
                            <div class="relative">
                                <input type="password" name="current_password" id="sub_current_password" class="w-full px-3 py-2 border rounded-md pr-10" placeholder="Leave blank if not changing password">
                                <button type="button" class="absolute inset-y-0 right-2 flex items-center text-gray-500" onclick="togglePassword('sub_current_password','sub_current_toggle')" aria-label="Toggle current password">
                                    <i id="sub_current_toggle" class="fas fa-eye-slash"></i>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-sm text-gray-600">New Password</label>
                                <div class="relative">
                                    <input type="password" name="new_password" id="sub_new_password" class="w-full px-3 py-2 border rounded-md pr-10" placeholder="New password">
                                    <button type="button" class="absolute inset-y-0 right-2 flex items-center text-gray-500" onclick="togglePassword('sub_new_password','sub_new_toggle')" aria-label="Toggle new password">
                                        <i id="sub_new_toggle" class="fas fa-eye-slash"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="text-sm text-gray-600">Confirm New Password</label>
                                <div class="relative">
                                    <input type="password" name="confirm_password" id="sub_confirm_password" class="w-full px-3 py-2 border rounded-md pr-10" placeholder="Confirm new password">
                                    <button type="button" class="absolute inset-y-0 right-2 flex items-center text-gray-500" onclick="togglePassword('sub_confirm_password','sub_confirm_toggle')" aria-label="Toggle confirm password">
                                        <i id="sub_confirm_toggle" class="fas fa-eye-slash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end space-x-2">
                        <button type="button" onclick="closeSubadminProfile()" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openSubadminProfile() {
            document.getElementById('subadminProfileModal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
        function closeSubadminProfile() {
            document.getElementById('subadminProfileModal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        // Toggle password visibility for a given input and icon
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            if (input.getAttribute('type') === 'password') {
                input.setAttribute('type', 'text');
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.setAttribute('type', 'password');
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }

        // Basic client-side validation for password match and length
        document.getElementById('subadminProfileForm').addEventListener('submit', function(e) {
            const newPwd = document.getElementById('sub_new_password').value;
            const confirm = document.getElementById('sub_confirm_password').value;
            if (newPwd || confirm) {
                if (newPwd !== confirm) {
                    e.preventDefault();
                    alert('New passwords do not match.');
                    return;
                }
                if (newPwd && newPwd.length < 8) {
                    e.preventDefault();
                    alert('New password must be at least 8 characters long.');
                    return;
                }
            }
        });
    </script>