<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!-- Responsive Sidebar for Sub-Admin -->
<style>
/* Overlay for mobile sidebar */
#sidebar-overlay {
    display: none;
}
@media (max-width: 1023px) {
    #sidebar-overlay.active {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.4);
        z-index: 39;
    }
}
</style>

<div id="sidebar-overlay"></div>
<aside id="subadmin-sidebar" class="w-72 bg-gradient-to-b from-blue-900 to-blue-800 text-white min-h-screen p-6 shadow-xl fixed inset-y-0 left-0 z-40 transform -translate-x-full lg:relative lg:translate-x-0 transition-transform duration-300 ease-in-out overflow-y-auto max-h-screen">
    <div class="flex items-center justify-between mb-8 relative">
        <div class="flex items-center">
            <img src="Bnhslogo.png" alt="School Logo" class="h-16 w-auto rounded-full border-2 border-yellow-300">
            <h2 class="ml-4 text-xl font-bold">Researh Adviser</h2>
        </div>
        <button id="close-sidebar-btn" class="lg:hidden text-white hover:text-yellow-300 absolute top-0 right-0 mt-2 mr-2">
            <i class="fas fa-times text-2xl"></i>
        </button>
    </div>
    <ul class="space-y-3">
        <li><a href="subadmin_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-home mr-3"></i> Dashboard</a></li>
        <li><a href="subadmin_research_approvals.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-book mr-3"></i> Research Approvals</a></li>
        <li><a href="archived_research.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-archive mr-3"></i> Archived Research</a></li>
        <li>
            <a href="subadmin_verify_students.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition relative">
                <i class="fas fa-user-check mr-3"></i> Verify Students
                <?php
                // Show badge with count of unverified students
                try {
                    include_once 'db.php';
                    $stmt = $conn->prepare("SELECT COUNT(*) FROM students WHERE is_verified = 0");
                    $stmt->execute();
                    $pending_count = $stmt->fetchColumn();
                    if ($pending_count > 0) {
                        echo '<span class="absolute right-2 top-2 bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">' . $pending_count . '</span>';
                    }
                } catch (Exception $e) {
                    // Fail silently
                }
                ?>
            </a>
        </li>
        <li><a href="repository.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-database mr-3"></i> Research Repository</a></li>
        <li><a href="subadmin_view_students.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-user-graduate mr-3"></i> View All Students</a></li>
        <li><a href="subadmin_announcements.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-bullhorn mr-3"></i> Announcements</a></li>
        <li><a href="subadmin_upload_research.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-upload mr-3"></i> Upload Research Project</a></li>
        <li><a href="admin_logout.php" class="flex items-center p-3 rounded-lg hover:bg-red-700 text-red-200"><i class="fas fa-sign-out-alt mr-3"></i> Logout</a></li>
    </ul>
</aside>

<!-- Mobile sidebar toggle button -->
<button id="open-sidebar-btn" class="fixed top-4 left-4 z-50 bg-blue-900 text-white p-2 rounded-full shadow-lg lg:hidden">
    <i class="fas fa-bars text-2xl"></i>
</button>

<script>
// Sidebar open/close logic for mobile
const sidebar = document.getElementById('subadmin-sidebar');
const openBtn = document.getElementById('open-sidebar-btn');
const closeBtn = document.getElementById('close-sidebar-btn');
const overlay = document.getElementById('sidebar-overlay');

function openSidebar() {
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.add('active');
}
function closeSidebar() {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.remove('active');
}

openBtn.addEventListener('click', openSidebar);
closeBtn.addEventListener('click', closeSidebar);
overlay.addEventListener('click', closeSidebar);

// Ensure sidebar is visible on large screens
window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('active');
    } else {
        sidebar.classList.add('-translate-x-full');
    }
});
</script>