<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "You must be logged in as an admin.";
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$total_students = $verified_students = $unverified_students = 0;
$strand_counts = $research_stats = $year_data = $recent_research = $strand_research_data = [];
$gradeStats = [];

try {
    // Total Students
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM students");
    $stmt->execute();
    $total_students = $stmt->fetch()['total'];

    // Verified vs Unverified
    $stmt = $conn->prepare("SELECT COUNT(*) as verified FROM students WHERE is_verified = 1");
    $stmt->execute();
    $verified_students = $stmt->fetch()['verified'];
    $unverified_students = $total_students - $verified_students;

    // Students by Strand
    $stmt = $conn->prepare("SELECT strand, COUNT(*) as count FROM students GROUP BY strand ORDER BY count DESC");
    $stmt->execute();
    $strand_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Research Submission Stats
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_submissions,
            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected
        FROM research_submission
    ");
    $stmt->execute();
    $research_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Students by Grade Level
    $stmt = $conn->query("SELECT grade, COUNT(*) as count FROM students GROUP BY grade ORDER BY grade");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $gradeStats[$row['grade']] = $row['count'];
    }

    // Research by Status (Approved, Pending)
    $researchStatus = ['Approved' => $research_stats['approved'] ?? 0, 'Pending' => $research_stats['pending'] ?? 0];

    // Students by Strand (for pie chart)
    $strands = array_column($strand_counts, 'strand');
    $strandCounts = array_column($strand_counts, 'count');

} catch (PDOException $e) {
    $error_message = "Error fetching analytics: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Analytics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .gradient-border {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            padding: 2px;
            border-radius: 1rem;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen flex flex-col md:flex-row">
    <!-- Include the sidebar -->
    <?php include 'admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-4 sm:p-6 md:p-8 w-full">
        <!-- Header -->
        <header class="bg-white rounded-2xl shadow-lg p-4 sm:p-6 md:p-8 mb-6 md:mb-8 border border-gray-200">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 md:gap-0">
                <div>
                    <h1 class="text-4xl font-extrabold text-blue-900 flex items-center">
                        <i class="fas fa-chart-line mr-3"></i> Analytics Dashboard
                    </h1>
                    <p class="text-lg text-gray-700 mt-2">
                        Comprehensive insights for the <span class="font-semibold text-blue-700">Online Research Repository</span> at <span class="font-semibold text-blue-700">Becuran National High School</span>.
                    </p>
                    <p class="mt-3 text-gray-600">Track student activity, submissions, and verification in real time.</p>
                </div>
                <div class="mt-4 md:mt-0 text-right">
                    <p class="text-sm text-gray-500">Last Updated</p>
                    <p class="text-lg font-semibold text-blue-900"><?= date('M d, Y \a\t h:i A') ?></p>
                </div>
            </div>
        </header>
    <!-- Analytics Cards -->
<div class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 md:mb-8">

<!-- Total Students -->
<div class="bg-white rounded-xl p-4 sm:p-6 text-center shadow-md h-full 
        hover:shadow-lg transition-shadow duration-300 ease-in-out 
        outline-none focus:outline-none focus:ring-0 
        active:shadow-md active:transform-none"
    tabindex="-1">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Total Students</p>
            <p class="text-3xl font-bold text-blue-900 mt-1"><?= number_format($total_students) ?></p>
        </div>
        <div class="text-blue-600 text-4xl">
            <i class="fas fa-users"></i>
        </div>
    </div>
</div>

<!-- Verified Students -->
<div class="bg-white rounded-xl p-4 sm:p-6 text-center shadow-md h-full 
        hover:shadow-lg transition-shadow duration-300 ease-in-out 
        outline-none focus:outline-none focus:ring-0 
        active:shadow-md active:transform-none"
    tabindex="-1">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Verified</p>
            <p class="text-3xl font-bold text-green-600 mt-1"><?= number_format($verified_students) ?></p>
        </div>
        <div class="text-green-500 text-4xl">
            <i class="fas fa-user-check"></i>
        </div>
    </div>
</div>

<!-- Research Submissions -->
<div class="bg-white rounded-xl p-4 sm:p-6 text-center shadow-md h-full 
        hover:shadow-lg transition-shadow duration-300 ease-in-out 
        outline-none focus:outline-none focus:ring-0 
        active:shadow-md active:transform-none"
    tabindex="-1">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Total Submissions</p>
            <p class="text-3xl font-bold text-purple-600 mt-1"><?= number_format($research_stats['total_submissions'] ?? 0) ?></p>
        </div>
        <div class="text-purple-500 text-4xl">
            <i class="fas fa-file-alt"></i>
        </div>
    </div>
</div>

<!-- Approved Research -->
<div class="bg-white rounded-xl p-4 sm:p-6 text-center shadow-md h-full 
        hover:shadow-lg transition-shadow duration-300 ease-in-out 
        outline-none focus:outline-none focus:ring-0 
        active:shadow-md active:transform-none"
    tabindex="-1">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 uppercase tracking-wide">Approved</p>
            <p class="text-3xl font-bold text-orange-600 mt-1"><?= number_format($research_stats['approved'] ?? 0) ?></p>
        </div>
        <div class="text-orange-500 text-4xl">
            <i class="fas fa-check-circle"></i>
        </div>
    </div>
</div>

</div>
        <!-- Charts Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 mb-6 md:mb-8">
            <!-- Students by Grade Level -->
            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 col-span-1">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2">Students by Grade Level</h3>
                <canvas id="gradeChart" class="w-full"></canvas>
            </div>
            <!-- Students by Strand -->
            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2">Students by Strand</h3>
                <canvas id="studentsChart" class="w-full"></canvas>
            </div>
            <!-- Research Status -->
            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 border-b pb-2">Research Status</h3>
                <canvas id="researchChart" class="w-full"></canvas>
            </div>
        </div>
        
            <!-- Quick Actions -->
            <div class="lg:col-span-2 grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 md:grid-cols-3 gap-4 sm:gap-6">
                <!-- Create Sub-Admin -->
                <a href="create_subadmin.php" class="block bg-gradient-to-br from-blue-500 to-blue-700 text-white p-4 sm:p-6 rounded-xl shadow hover:shadow-xl transition-all duration-300 card-hover text-center">
                    <i class="fas fa-user-plus text-3xl mb-3"></i>
                    <h4 class="font-bold text-lg">Create Sub-Admin</h4>
                    <p class="text-blue-100 text-sm mt-1">Add new admin with custom roles</p>
                </a>
                <!-- Research Approvals -->
                <a href="research_approvals.php" class="block bg-gradient-to-br from-green-500 to-green-700 text-white p-4 sm:p-6 rounded-xl shadow hover:shadow-xl transition-all duration-300 card-hover text-center">
                    <i class="fas fa-check-double text-3xl mb-3"></i>
                    <h4 class="font-bold text-lg">Research Approvals</h4>
                    <p class="text-green-100 text-sm mt-1">Review pending submissions</p>
                </a>
                <!-- Student Verification -->
                <a href="verify_students.php" class="block bg-gradient-to-br from-purple-500 to-purple-700 text-white p-4 sm:p-6 rounded-xl shadow hover:shadow-xl transition-all duration-300 card-hover text-center">
                    <i class="fas fa-user-shield text-3xl mb-3"></i>
                    <h4 class="font-bold text-lg">Student Verification</h4>
                    <p class="text-purple-100 text-sm mt-1">Approve new student accounts</p>
                </a>
            </div>
        </div>
        <!-- Error Display -->
        <?php if (isset($error_message)): ?>
            <div class="mt-8 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <strong>Error:</strong> <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
    </main>
    <script>
        // Students by Grade Level (Bar Chart)
        const gradeChart = new Chart(document.getElementById('gradeChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($gradeStats)) ?>,
                datasets: [{
                    label: 'Students',
                    data: <?= json_encode(array_values($gradeStats)) ?>,
                    backgroundColor: '#3B82F6',
                    borderColor: '#2563EB',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: true }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Number of Students' }
                    },
                    x: {
                        title: { display: true, text: 'Grade Level' }
                    }
                }
            }
        });

        // Students by Strand (Pie Chart)
        const studentsChart = new Chart(document.getElementById('studentsChart'), {
            type: 'pie',
            data: {
                labels: <?= json_encode($strands) ?>,
                datasets: [{
                    data: <?= json_encode($strandCounts) ?>,
                    backgroundColor: [
                        '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        // Research Status (Bar Chart)
        const researchChart = new Chart(document.getElementById('researchChart'), {
            type: 'bar',
            data: {
                labels: ['Approved', 'Pending'],
                datasets: [{
                    label: 'Research Papers',
                    data: [<?= $researchStatus['Approved'] ?>, <?= $researchStatus['Pending'] ?>],
                    backgroundColor: ['#10B981', '#F59E0B'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                },
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
    </script>
</body>
</html>