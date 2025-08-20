<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "You must be logged in as an admin.";
    header("Location: admin_login.php");
    exit();
}

// Fetch analytics data
try {
    // Get total students registered
    $total_students = 0;
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM students");
    $stmt->execute();
    $total_students = $stmt->fetch()['total'];

    // Get students per strand
    $stmt = $conn->prepare("SELECT strand, COUNT(*) as count FROM students GROUP BY strand ORDER BY count DESC");
    $stmt->execute();
    $strand_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get verified students count
    $stmt = $conn->prepare("SELECT COUNT(*) as verified FROM students WHERE is_verified = 1");
    $stmt->execute();
    $verified_students = $stmt->fetch()['verified'];

    // Calculate unverified students
    $unverified_students = $total_students - $verified_students;

    // Get research submission statistics
    $stmt = $conn->prepare("SELECT 
                            COUNT(*) as total_submissions,
                            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
                            SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
                            SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected
                          FROM research_submission");
    $stmt->execute();
    $research_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get research submissions per year
    $stmt = $conn->prepare("SELECT year, COUNT(*) as count FROM research_submission GROUP BY year ORDER BY year DESC");
    $stmt->execute();
    $year_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get recent research titles
    $stmt = $conn->prepare("SELECT title, status, created_at FROM research_submission ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $recent_research = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get research submissions by strand
    $stmt = $conn->prepare("SELECT s.strand, COUNT(r.id) as research_count 
                          FROM students s 
                          LEFT JOIN research_submission r ON s.id = r.student_id 
                          GROUP BY s.strand 
                          ORDER BY research_count DESC");
    $stmt->execute();
    $strand_research_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
</head>
<body class="bg-gray-100 flex">

    <!-- Sidebar -->
    <aside class="w-70 bg-blue-900 text-white min-h-screen p-6">
        <div class="flex justify-center mb-6">
            <img src="Bnhslogo.png" alt="Logo" class="h-16 w-auto">
        </div>
        <h2 class="text-3xl font-bold mb-6">Admin Panel</h2>
        <ul class="space-y-2">
            <li><a href="admin_dashboard.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-home mr-2"></i>Dashboard
            </a></li>
            <li><a href="admin_dashboard_analytics.php" class="block text-lg text-yellow-300 font-semibold">
                <i class="fas fa-chart-bar mr-2"></i>Analytics
            </a></li>
            <li><a href="research_approvals.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-book mr-2"></i>Research Approvals
            </a></li>
            <li><a href="archived_research.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-archive mr-2"></i>Archived Research
            </a></li>
            <li><a href="verify_students.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-user-check mr-2"></i>Verify Students
            </a></li>
            <li><a href="repository.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-database mr-2"></i>Research Repository
            </a></li>
            <li><a href="manage_subadmins.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-users-cog mr-2"></i>Manage Sub-Admins
            </a></li>
            <li><a href="view_students.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-user-graduate mr-2"></i>View All Students
            </a></li>
            <li><a href="announcements.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-bullhorn mr-2"></i>Announcements
            </a></li>
            <li><a href="admin_logout.php" class="block text-lg hover:text-yellow-300 transition-colors">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-10">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-md p-8 mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-4xl font-extrabold text-blue-900 mb-4">
                        <i class="fas fa-chart-line mr-3"></i>Analytics Dashboard
                    </h2>
            <p class="text-xl text-gray-700 leading-relaxed">
                        Comprehensive analytics for the <span class="text-blue-700 font-semibold">Online Research Repository</span> 
                        at <span class="text-blue-700 font-semibold">Becuran National High School</span>.
            </p>
            <p class="mt-4 text-gray-600">
                        Monitor student registrations, research submissions, and approval statistics in real-time.
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">Last Updated</p>
                    <p class="text-lg font-semibold text-blue-900"><?= date('M d, Y H:i') ?></p>
                </div>
            </div>
        </div>

        <!-- Analytics Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Students Card -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium uppercase tracking-wide">Total Students</p>
                        <p class="text-4xl font-bold mt-2"><?= $total_students ?></p>
                        <p class="text-blue-200 text-sm mt-1">Registered students</p>
                    </div>
                    <div class="bg-blue-400 p-4 rounded-full">
                        <i class="fas fa-users text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Verified Students Card -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium uppercase tracking-wide">Verified Students</p>
                        <p class="text-4xl font-bold mt-2"><?= $verified_students ?></p>
                        <p class="text-green-200 text-sm mt-1">Approved accounts</p>
                    </div>
                    <div class="bg-green-400 p-4 rounded-full">
                        <i class="fas fa-user-check text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Total Research Submissions Card -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium uppercase tracking-wide">Research Submissions</p>
                        <p class="text-4xl font-bold mt-2"><?= $research_stats['total_submissions'] ?? 0 ?></p>
                        <p class="text-purple-200 text-sm mt-1">Total submissions</p>
                    </div>
                    <div class="bg-purple-400 p-4 rounded-full">
                        <i class="fas fa-file-alt text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Approved Research Card -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform duration-300">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium uppercase tracking-wide">Approved Research</p>
                        <p class="text-4xl font-bold mt-2"><?= $research_stats['approved'] ?? 0 ?></p>
                        <p class="text-orange-200 text-sm mt-1">Published papers</p>
                    </div>
                    <div class="bg-orange-400 p-4 rounded-full">
                        <i class="fas fa-check-circle text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Registration Analytics -->
        <div class="bg-white rounded-lg shadow-md p-8 mb-8">
            <h2 class="text-2xl font-bold text-blue-900 mb-4">📊 Student Registration Analytics</h2>
            <p class="text-lg mb-6">Total Students Registered: <span class="font-bold text-blue-700 text-2xl"><?= $total_students ?></span></p>
            
            <!-- Strand Breakdown Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
                <?php foreach ($strand_counts as $row): ?>
                    <div class="bg-blue-100 rounded-lg p-4 flex items-center justify-between hover:bg-blue-200 transition-colors">
                        <span class="font-semibold text-blue-900"><?= htmlspecialchars($row['strand']) ?></span>
                        <span class="text-xl font-bold text-blue-700"><?= $row['count'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Student Registration Chart -->
            <div class="mt-8">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Student Registrations by Strand</h3>
                <div style="height: 400px;">
                    <canvas id="strandChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Research Submissions Status Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-chart-bar mr-2 text-green-600"></i>Research Submission Status
                    </h3>
                    <div class="bg-green-100 p-2 rounded-lg">
                        <i class="fas fa-info-circle text-green-600"></i>
                    </div>
                </div>
                <div style="height: 300px;">
                    <canvas id="researchStatusChart"></canvas>
                </div>
            </div>

            <!-- Research Submissions by Strand Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-chart-area mr-2 text-orange-600"></i>Research Submissions by Strand
                    </h3>
                    <div class="bg-orange-100 p-2 rounded-lg">
                        <i class="fas fa-info-circle text-orange-600"></i>
                    </div>
                </div>
                <div style="height: 300px;">
                    <canvas id="strandResearchChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Research Submissions by Year Chart -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-chart-line mr-2 text-purple-600"></i>Research Submissions by Year
                </h3>
                <div class="bg-purple-100 p-2 rounded-lg">
                    <i class="fas fa-info-circle text-purple-600"></i>
                </div>
            </div>
            <div style="height: 300px;">
                <canvas id="yearChart"></canvas>
            </div>
        </div>

        <!-- Recent Research Submissions Table -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-clock mr-2 text-red-600"></i>Recent Research Submissions
                </h3>
                <a href="research_approvals.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-eye mr-2"></i>View All
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-file-alt mr-2"></i>Research Title
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-info-circle mr-2"></i>Status
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-calendar mr-2"></i>Submitted Date
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($recent_research)): ?>
                            <?php foreach ($recent_research as $research): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <i class="fas fa-file-text mr-2 text-blue-600"></i>
                                            <?= htmlspecialchars($research['title']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $status_class = '';
                                        $status_text = '';
                                        $status_icon = '';
                                        switch ($research['status']) {
                                            case 0:
                                                $status_class = 'bg-yellow-100 text-yellow-800';
                                                $status_text = 'Pending';
                                                $status_icon = 'fas fa-clock';
                                                break;
                                            case 1:
                                                $status_class = 'bg-green-100 text-green-800';
                                                $status_text = 'Approved';
                                                $status_icon = 'fas fa-check';
                                                break;
                                            case 2:
                                                $status_class = 'bg-red-100 text-red-800';
                                                $status_text = 'Rejected';
                                                $status_icon = 'fas fa-times';
                                                break;
                                        }
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_class ?>">
                                            <i class="<?= $status_icon ?> mr-1"></i>
                                            <?= $status_text ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <i class="fas fa-calendar-day mr-2 text-gray-400"></i>
                                        <?= date('M d, Y', strtotime($research['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-4 block"></i>
                                    No recent research submissions
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<!-- Change Homepage Background -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
    <h3 class="text-2xl font-bold text-blue-900 mb-4">🖼️ Change Homepage Background</h3>

    <?php if (isset($_SESSION['bg_success'])): ?>
        <div class="mb-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            <?= $_SESSION['bg_success']; unset($_SESSION['bg_success']); ?>
        </div>
    <?php endif; ?>

    <form action="update_home_bg.php" method="POST" enctype="multipart/form-data">
        <div>
            <label for="background_image" class="block text-gray-700 mb-2">Upload New Background Image</label>
            <input type="file" name="background_image" id="background_image" accept="image/*" required
                class="border px-3 py-2 rounded w-full">
        </div>
        <button type="submit"
            class="mt-4 bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">
            Upload Background
        </button>
    </form>
</div>

        <!-- Quick Actions Section -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Create Sub-Admin Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center mb-4">
                    <div class="bg-blue-100 p-3 rounded-full mr-4">
                        <i class="fas fa-user-plus text-blue-700 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold">Create Sub-Admin</h3>
                </div>
                <p class="text-gray-600 mb-4">Add new sub-admin with specific permissions and access controls.</p>
                <a href="create_subadmin.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors inline-flex items-center">
                    <i class="fas fa-plus mr-2"></i>Create Now
                </a>
            </div>

            <!-- Research Approvals Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center mb-4">
                    <div class="bg-green-100 p-3 rounded-full mr-4">
                        <i class="fas fa-check-double text-green-700 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold">Research Approvals</h3>
                </div>
                <p class="text-gray-600 mb-4">Review and approve pending research submissions from students.</p>
                <a href="research_approvals.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors inline-flex items-center">
                    <i class="fas fa-eye mr-2"></i>View Approvals
                </a>
            </div>

            <!-- Student Verification Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center mb-4">
                    <div class="bg-purple-100 p-3 rounded-full mr-4">
                        <i class="fas fa-user-shield text-purple-700 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold">Student Verification</h3>
                </div>
                <p class="text-gray-600 mb-4">Verify new student accounts and manage student access.</p>
                <a href="verify_students.php" class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-colors inline-flex items-center">
                    <i class="fas fa-users mr-2"></i>Verify Students
                </a>
            </div>
        </div>
    </main>

        <!-- Chart.js Scripts -->
        <script>
        // Student Registrations by Strand (Pie Chart)
        const strandPieCtx = document.getElementById('strandChart').getContext('2d');
        const strandData = <?= json_encode($strand_counts) ?>;
        
        new Chart(strandPieCtx, {
            type: 'pie',
            data: {
                labels: strandData.map(item => item.strand),
                datasets: [{
                    data: strandData.map(item => item.count),
                    backgroundColor: [
                        '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4'
                    ],
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverBorderWidth: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Research Submission Status Chart
        const researchCtx = document.getElementById('researchStatusChart').getContext('2d');
        const researchStats = <?= json_encode($research_stats) ?>;
        
        new Chart(researchCtx, {
            type: 'bar',
            data: {
                labels: ['Pending', 'Approved', 'Rejected'],
                datasets: [{
                    label: 'Research Submissions',
                    data: [
                        researchStats.pending || 0,
                        researchStats.approved || 0,
                        researchStats.rejected || 0
                    ],
                    backgroundColor: [
                        '#F59E0B',
                        '#10B981',
                        '#EF4444'
                    ],
                    borderWidth: 0,
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.label}: ${context.parsed.y} submissions`;
                            }
                        }
                    }
                }
            }
        });

        // Research Submissions by Year Chart
        const yearCtx = document.getElementById('yearChart').getContext('2d');
        const yearData = <?= json_encode($year_data) ?>;
        
        new Chart(yearCtx, {
            type: 'line',
            data: {
                labels: yearData.map(item => item.year),
                datasets: [{
                    label: 'Research Submissions',
                    data: yearData.map(item => item.count),
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 4,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#3B82F6',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Submissions: ${context.parsed.y}`;
                            }
                        }
                    }
                }
            }
        });

        // Research Submissions by Strand Chart
        const strandResearchCtx = document.getElementById('strandResearchChart').getContext('2d');
        const strandResearchData = <?= json_encode($strand_research_data) ?>;
        
        new Chart(strandResearchCtx, {
            type: 'polarArea',
            data: {
                labels: strandResearchData.map(item => item.strand),
                datasets: [{
                    data: strandResearchData.map(item => item.research_count),
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(139, 92, 246, 0.8)',
                        'rgba(6, 182, 212, 0.8)'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${context.label}: ${context.parsed} research papers`;
                            }
                        }
                    }
                }
            }
        });
    </script>

</body>
</html>