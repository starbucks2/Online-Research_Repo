<?php include 'db.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Becuran National High School - Research Repository</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom styles -->
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        .hero-gradient {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(29, 78, 216, 0.9) 100%);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .nav-link {
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: #93c5fd !important;
            transform: translateY(-2px);
        }
        .btn-primary {
            background: linear-gradient(to right, #2563eb, #1d4ed8);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .btn-primary:hover {
            background: linear-gradient(to right, #1d4ed8, #1e40af);
            transform: translateY(-2px);
        }
        .section-title {
            position: relative;
            display: inline-block;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: #3b82f6;
        }
        .stat-card {
            background: linear-gradient(135deg,rgb(0, 0, 0) 0%,rgb(238, 233, 233) 100%);
            border-left: 4px solid #0ea5e9;
        }
        .stat-card:nth-child(2) {
            border-left-color:rgb(154, 238, 19);
            background: linear-gradient(135deg,rgb(8, 8, 8) 0%, #d1fae5 100%);
        }
        .stat-card:nth-child(3) {
            border-left-color: #f59e0b;
            background: linear-gradient(135deg,rgb(0, 0, 0) 0%, #fef3c7 100%);
        }
        .stat-card:nth-child(4) {
            border-left-color: #ef4444;
            background: linear-gradient(135deg,rgb(3, 3, 3) 0%, #fecaca 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
     <?php include 'navbar.php'; ?>

    <!-- Hero Section -->
    <section id="home" class="relative min-h-screen flex items-center justify-center overflow-hidden px-4 sm:px-0">
        <div class="absolute inset-0 bg-black opacity-50"></div>
        <div class="absolute inset-0" style="background-image: url('bnhsbackground.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; z-index: -1;"></div>
        
    <div class="container mx-auto px-2 sm:px-4 text-center text-white relative z-10">
            <h1 class="text-3xl sm:text-4xl md:text-6xl font-bold mb-4 sm:mb-6 animate-fade-in">Welcome to Becuran National High School</h1>
            <p class="text-base sm:text-xl md:text-2xl mb-6 sm:mb-8 max-w-3xl mx-auto animate-fade-in-delay">
                A premier educational institution empowering students through innovative learning and research excellence.
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-3 sm:gap-4">
                <a href="#research" class="btn-primary text-white px-8 py-4 rounded-lg text-lg font-semibold transition-all duration-300 flex items-center justify-center">
                    <i class="fas fa-book-open mr-3"></i> Explore Research Repository
                </a>
                <a href="#about" class="bg-white text-blue-900 hover:bg-gray-100 px-8 py-4 rounded-lg text-lg font-semibold transition-all duration-300 flex items-center justify-center">
                    <i class="fas fa-info-circle mr-3"></i> Learn About Us
                </a>
            </div>
        </div>
        
        <!-- Floating elements for visual interest -->
        <div class="absolute top-20 left-10 text-blue-200 opacity-30 animate-bounce">
            <i class="fas fa-graduation-cap text-6xl"></i>
        </div>
        <div class="absolute bottom-20 right-10 text-blue-200 opacity-30 animate-bounce" style="animation-delay: 1s;">
            <i class="fas fa-book text-6xl"></i>
        </div>
        <div class="absolute top-1/2 right-10 text-blue-200 opacity-30 animate-bounce" style="animation-delay: 2s;">
            <i class="fas fa-microscope text-6xl"></i>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-12 sm:py-16 md:py-20 bg-white">
    <div class="container mx-auto px-2 sm:px-4">
            <div class="text-center mb-10 sm:mb-16">
                <h2 class="section-title text-2xl sm:text-3xl md:text-4xl font-bold text-gray-800 mb-4 sm:mb-6 mx-auto">About Becuran National High School</h2>
                <p class="text-base sm:text-lg text-gray-600 max-w-3xl mx-auto">
                    Dedicated to academic excellence and holistic development, we prepare students for success in higher education and beyond.
                </p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 sm:gap-12 items-center">
                <div class="space-y-6">
                    <div class="flex items-start">
                        <div class="flex-shrink-0 bg-blue-100 p-3 rounded-full mr-4">
                            <i class="fas fa-lightbulb text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">Our Mission</h3>
                            <p class="text-gray-600">To provide quality education that develops competent, God-loving, and productive citizens through innovative teaching and learning approaches.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0 bg-green-100 p-3 rounded-full mr-4">
                            <i class="fas fa-eye text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">Our Vision</h3>
                            <p class="text-gray-600">A center of excellence in basic education that produces globally competitive and morally upright graduates.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0 bg-yellow-100 p-3 rounded-full mr-4">
                            <i class="fas fa-chart-line text-yellow-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">Academic Excellence</h3>
                            <p class="text-gray-600">We offer diverse academic programs including STEM, ABM, HUMSS, GAS, and TVL strands, preparing students for various career paths.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0 bg-purple-100 p-3 rounded-full mr-4">
                            <i class="fas fa-hands-helping text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">Research & Innovation</h3>
                            <p class="text-gray-600">Our online research repository fosters a culture of inquiry, critical thinking, and innovation among students and faculty.</p>
                        </div>
                    </div>
                </div>
                
                <div class="relative">
                    <img src="bnhsbackground.jpg" alt="Becuran National High School" class="rounded-lg shadow-2xl w-full h-56 sm:h-80 md:h-96 object-cover">
                    <div class="absolute inset-0 bg-gradient-to-tr from-blue-600 to-transparent opacity-20 rounded-lg"></div>
                    <div class="absolute bottom-2 sm:bottom-6 left-2 sm:left-6 bg-white bg-opacity-90 p-2 sm:p-4 rounded-lg shadow-lg">
                        <div class="flex items-center">
                            <i class="fas fa-award text-yellow-500 mr-2"></i>
                            <span class="font-semibold text-xs sm:text-base">Accredited by DepEd</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Research Section -->
    <section id="research" class="py-12 sm:py-16 md:py-20 bg-gray-50">
    <div class="container mx-auto px-2 sm:px-4">
            <div class="text-center mb-10 sm:mb-16">
                <h2 class="section-title text-2xl sm:text-3xl md:text-4xl font-bold text-gray-800 mb-4 sm:mb-6 mx-auto">Research Repository</h2>
                <p class="text-base sm:text-lg text-gray-600 max-w-3xl mx-auto">
                    Access a comprehensive collection of student research papers across various academic disciplines and strands.
                </p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 sm:gap-8">
                <div class="bg-white rounded-xl shadow-lg p-8 card-hover transition-all duration-300">
                    <div class="text-green-600 mb-4">
                        <i class="fas fa-flask text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">STEM Research</h3>
                    <p class="text-gray-600 mb-4">Explore scientific investigations and technological innovations from our Science, Technology, Engineering, and Mathematics students.</p>
                    <a href="repository.php?strand=STEM" class="text-green-600 font-semibold hover:text-green-800 flex items-center">
                        Browse STEM Research <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
                
                <div class="bg-white rounded-xl shadow-lg p-8 card-hover transition-all duration-300">
                    <div class="text-blue-600 mb-4">
                        <i class="fas fa-chart-line text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">ABM Research</h3>
                    <p class="text-gray-600 mb-4">Discover business studies, financial analyses, and economic research from our Accountancy, Business, and Management students.</p>
                    <a href="repository.php?strand=ABM" class="text-blue-600 font-semibold hover:text-blue-800 flex items-center">
                        Browse ABM Research <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
                
                <div class="bg-white rounded-xl shadow-lg p-8 card-hover transition-all duration-300">
                    <div class="text-red-600 mb-4">
                        <i class="fas fa-users text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">HUMSS Research</h3>
                    <p class="text-gray-600 mb-4">Engage with social sciences, humanities, and cultural studies from our Humanities and Social Sciences students.</p>
                    <a href="repository.php?strand=HUMSS" class="text-red-600 font-semibold hover:text-red-800 flex items-center">
                        Browse HUMSS Research <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-8 card-hover transition-all duration-300">
                    <div class="text-purple-600 mb-4">
                        <i class="fas fa-user-graduate text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">GAS Research</h3>
                    <p class="text-gray-600 mb-4">Access a diverse range of interdisciplinary studies from our General Academic Strand students.</p>
                    <a href="repository.php?strand=GAS" class="text-purple-600 font-semibold hover:text-purple-800 flex items-center">
                        Browse GAS Research <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-8 card-hover transition-all duration-300">
                    <div class="text-yellow-600 mb-4">
                        <i class="fas fa-tools text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">TVL Research</h3>
                    <p class="text-gray-600 mb-4">Dive into technical-vocational and livelihood projects, from ICT to home economics and industrial arts.</p>
                    <a href="repository.php?strand=TVL" class="text-yellow-600 font-semibold hover:text-yellow-800 flex items-center">
                        Browse TVL Research <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-10 sm:py-14 md:py-16 bg-blue-900 text-white">
    <div class="container mx-auto px-2 sm:px-4">
            <div class="text-center mb-10 sm:mb-16">
                <h2 class="section-title text-2xl sm:text-3xl md:text-4xl font-bold mb-4 sm:mb-6 mx-auto text-white">School Statistics</h2>
                <p class="text-base sm:text-xl text-blue-100 max-w-3xl mx-auto">
                    Discover key insights about our academic community and research output.
                </p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <?php
                // Get total students
                $stmt = $conn->query("SELECT COUNT(*) as total FROM students");
                $totalStudents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                // Get total research papers
                $stmt = $conn->query("SELECT COUNT(*) as total FROM research_submission");
                $totalResearch = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                // Get approved research papers
                $stmt = $conn->query("SELECT COUNT(*) as total FROM research_submission WHERE status = 1");
                $approvedResearch = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                // Get pending research papers
                $stmt = $conn->query("SELECT COUNT(*) as total FROM research_submission WHERE status = 0");
                $pendingResearch = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                ?>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-700">Total Students</p>
                            <p class="text-3xl font-bold mt-1"><?= number_format($totalStudents) ?></p>
                        </div>
                        <div class="text-blue-600">
                            <i class="fas fa-user-graduate text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-700">Total Research</p>
                            <p class="text-3xl font-bold mt-1"><?= number_format($totalResearch) ?></p>
                        </div>
                        <div class="text-green-600">
                            <i class="fas fa-book text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-yellow-700">Pending Research</p>
                            <p class="text-3xl font-bold mt-1"><?= number_format($pendingResearch) ?></p>
                        </div>
                        <div class="text-yellow-600">
                            <i class="fas fa-clock text-3xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-red-700">Approved Research</p>
                            <p class="text-3xl font-bold mt-1"><?= number_format($approvedResearch) ?></p>
                        </div>
                        <div class="text-red-600">
                            <i class="fas fa-check-circle text-3xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Analytics Section -->
    <section id="analytics" class="py-12 sm:py-16 md:py-20 bg-white">
    <div class="container mx-auto px-2 sm:px-4">
            <div class="text-center mb-10 sm:mb-16">
                <h2 class="section-title text-2xl sm:text-3xl md:text-4xl font-bold text-gray-800 mb-4 sm:mb-6 mx-auto">Data Analytics</h2>
                <p class="text-base sm:text-lg text-gray-600 max-w-3xl mx-auto">
                    Visual insights into our academic performance and research trends.
                </p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-8 sm:gap-12">
                <!-- Students by Strand Chart -->
                <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 text-center">Students by Academic Strand</h3>
                    <?php
                    $strands = [];
                    $strandCounts = [];
                    $stmt = $conn->query("SELECT strand, COUNT(*) as count FROM students GROUP BY strand ORDER BY count DESC");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $strands[] = $row['strand'];
                        $strandCounts[] = $row['count'];
                    }
                    ?>
                    <canvas id="studentsChart" class="w-full" height="300"></canvas>
                </div>
                
                <!-- Research Status Chart -->
                <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 text-center">Research Paper Status</h3>
                    <?php
                    $researchStatus = ['Approved' => 0, 'Pending' => 0];
                    $stmt = $conn->query("SELECT status, COUNT(*) as count FROM research_submission GROUP BY status");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $key = $row['status'] == 1 ? 'Approved' : 'Pending';
                        $researchStatus[$key] = $row['count'];
                    }
                    ?>
                    <canvas id="researchChart" class="w-full" height="300"></canvas>
                </div>
                
                <!-- Students by Grade Level Chart -->
                <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 text-center">Students by Grade Level</h3>
                    <?php
                    $gradeStats = [];
                    $stmt = $conn->query("SELECT grade, COUNT(*) as count FROM students GROUP BY grade ORDER BY grade");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $gradeStats[$row['grade']] = $row['count'];
                    }
                    ?>
                    <canvas id="gradeChart" class="w-full" height="300"></canvas>
                </div>
                
                <!-- Research by Year Chart -->
                <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-6 text-center">Research Submissions by Year</h3>
                    <?php
                    $researchByYear = [];
                    $stmt = $conn->query("SELECT year, COUNT(*) as count FROM research_submission GROUP BY year ORDER BY year DESC LIMIT 5");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $researchByYear[$row['year']] = $row['count'];
                    }
                    ?>
                    <canvas id="yearChart" class="w-full" height="300"></canvas>
                </div>
            </div>
        </div>
    </section>

    <!-- Feedback Section -->
    <section id="feedback" class="py-12 sm:py-16 md:py-20 bg-gray-50">
    <div class="container mx-auto px-2 sm:px-4">
            <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="flex flex-col md:flex-row">
                    <div class="md:w-1/2 bg-blue-600 p-6 sm:p-8 text-white">
                        <h2 class="text-3xl font-bold mb-4">We Value Your Feedback</h2>
                        <p class="mb-6">Your insights help us improve our educational programs and research repository. Share your thoughts with us.</p>
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <i class="fas fa-envelope text-yellow-300 mr-3"></i>
                                <span>feedback@becurannhs.edu.ph</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-phone text-yellow-300 mr-3"></i>
                                <span>(046) 123-4567</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-map-marker-alt text-yellow-300 mr-3"></i>
                                <span>Becuran, Sta.Rita, Pampanga</span>
                            </div>
                        </div>
                    </div>
                    <div class="md:w-1/2 p-6 sm:p-8">
                        <form>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                                    Name
                                </label>
                                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="name" type="text" placeholder="Your name">
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                                    Email
                                </label>
                                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="email" type="email" placeholder="your.email@example.com">
                            </div>
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="subject">
                                    Subject
                                </label>
                                <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="subject">
                                    <option>General Feedback</option>
                                    <option>Research Repository</option>
                                    <option>Academic Programs</option>
                                    <option>Technical Issues</option>
                                </select>
                            </div>
                            <div class="mb-6">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="message">
                                    Message
                                </label>
                                <textarea class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="message" rows="4" placeholder="Your feedback or suggestions"></textarea>
                            </div>
                            <div class="flex items-center justify-between">
                                <button class="btn-primary text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline flex items-center" type="button">
                                    <i class="fas fa-paper-plane mr-2"></i> Send Feedback
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>


  <?php include 'footer.php'; ?>

    <!-- Scripts -->
    <script>
        // Mobile menu toggle
        document.getElementById('mobile-menu-button').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            const menuButton = document.getElementById('mobile-menu-button');
            const menu = document.getElementById('mobile-menu');
            if (!menuButton.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    window.scrollTo({
                        top: target.offsetTop - 80,
                        behavior: 'smooth'
                    });
                    
                    // Close mobile menu if open
                    document.getElementById('mobile-menu').classList.add('hidden');
                }
            });
        });

        // Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Students by Strand Chart
            new Chart(document.getElementById('studentsChart'), {
                type: 'pie',
                data: {
                    labels: <?= json_encode($strands) ?>,
                    datasets: [{
                        label: 'Students by Strand',
                        data: <?= json_encode($strandCounts) ?>,
                        backgroundColor: [
                            '#3B82F6', '#10B981', '#F59E0B', '#6366F1', '#EF4444'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });

            // Research Status Chart
            new Chart(document.getElementById('researchChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Approved', 'Pending'],
                    datasets: [{
                        label: 'Research Papers',
                        data: [<?= $researchStatus['Approved'] ?>, <?= $researchStatus['Pending'] ?>],
                        backgroundColor: ['#10B981', '#F59E0B'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });

            // Students by Grade Level Chart
            new Chart(document.getElementById('gradeChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_keys($gradeStats)) ?>,
                    datasets: [{
                        label: 'Number of Students',
                        data: <?= json_encode(array_values($gradeStats)) ?>,
                        backgroundColor: '#3B82F6',
                        borderColor: '#2563EB',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Students'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Grade Level'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Research by Year Chart
            new Chart(document.getElementById('yearChart'), {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_keys($researchByYear)) ?>,
                    datasets: [{
                        label: 'Research Submissions',
                        data: <?= json_encode(array_values($researchByYear)) ?>,
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        borderColor: '#3B82F6',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Submissions'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Year'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>