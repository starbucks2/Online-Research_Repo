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
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM students");
    $stmt->execute();
    $total_students = $stmt->fetch()['total'];

    $stmt = $conn->prepare("SELECT strand, COUNT(*) as count FROM students GROUP BY strand ORDER BY count DESC");
    $stmt->execute();
    $strand_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT COUNT(*) as verified FROM students WHERE is_verified = 1");
    $stmt->execute();
    $verified_students = $stmt->fetch()['verified'];
    $unverified_students = $total_students - $verified_students;

    $stmt = $conn->prepare("SELECT 
        COUNT(*) as total_submissions,
        SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected
        FROM research_submission");
    $stmt->execute();
    $research_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT year, COUNT(*) as count FROM research_submission GROUP BY year ORDER BY year DESC");
    $stmt->execute();
    $year_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Admin Dashboard | Analytics</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800">

<div class="max-w-screen-xl mx-auto px-4 py-6">
    <h1 class="text-4xl font-extrabold text-blue-700 mb-8">📊 Admin Dashboard: Data Analytics</h1>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
        <div class="bg-white p-6 rounded-2xl shadow-md text-center border border-blue-100">
            <p class="text-sm text-gray-500">Total Students</p>
            <h2 class="text-3xl font-bold text-blue-700 mt-2"><?= $total_students ?></h2>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-md text-center border border-green-100">
            <p class="text-sm text-gray-500">Verified</p>
            <h2 class="text-3xl font-bold text-green-600 mt-2"><?= $verified_students ?></h2>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-md text-center border border-yellow-100">
            <p class="text-sm text-gray-500">Unverified</p>
            <h2 class="text-3xl font-bold text-yellow-500 mt-2"><?= $unverified_students ?></h2>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-md text-center border border-purple-100">
            <p class="text-sm text-gray-500">Total Submissions</p>
            <h2 class="text-3xl font-bold text-purple-600 mt-2"><?= $research_stats['total_submissions'] ?></h2>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h3 class="text-lg font-semibold mb-4">📚 Student Distribution by Strand</h3>
            <canvas id="strandChart" height="300"></canvas>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h3 class="text-lg font-semibold mb-4">📄 Research Status</h3>
            <canvas id="researchStatusChart" height="300"></canvas>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h3 class="text-lg font-semibold mb-4">📅 Research Submissions per Year</h3>
            <canvas id="yearChart" height="300"></canvas>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-md">
            <h3 class="text-lg font-semibold mb-4">🧪 Research per Strand</h3>
            <canvas id="strandResearchChart" height="300"></canvas>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const strandData = <?= json_encode($strand_counts ?? []) ?>;
    const researchStats = <?= json_encode($research_stats ?? []) ?>;
    const yearData = <?= json_encode($year_data ?? []) ?>;
    const strandResearchData = <?= json_encode($strand_research_data ?? []) ?>;

    if (strandData.length && document.getElementById('strandChart')) {
        new Chart(document.getElementById('strandChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: strandData.map(item => item.strand),
                datasets: [{
                    data: strandData.map(item => item.count),
                    backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4'],
                    borderWidth: 2
                }]
            }
        });
    }

    if (researchStats && document.getElementById('researchStatusChart')) {
        new Chart(document.getElementById('researchStatusChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Pending', 'Approved', 'Rejected'],
                datasets: [{
                    label: 'Submissions',
                    data: [
                        researchStats.pending || 0,
                        researchStats.approved || 0,
                        researchStats.rejected || 0
                    ],
                    backgroundColor: ['#FBBF24', '#10B981', '#EF4444'],
                    borderRadius: 8
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    if (yearData.length && document.getElementById('yearChart')) {
        new Chart(document.getElementById('yearChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: yearData.map(item => item.year),
                datasets: [{
                    label: 'Submissions',
                    data: yearData.map(item => item.count),
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    if (strandResearchData.length && document.getElementById('strandResearchChart')) {
        new Chart(document.getElementById('strandResearchChart').getContext('2d'), {
            type: 'polarArea',
            data: {
                labels: strandResearchData.map(item => item.strand),
                datasets: [{
                    data: strandResearchData.map(item => item.research_count),
                    backgroundColor: ['#06B6D4', '#3B82F6', '#8B5CF6', '#F59E0B', '#10B981', '#EF4444']
                }]
            }
        });
    }
});
</script>

</body>
</html>
