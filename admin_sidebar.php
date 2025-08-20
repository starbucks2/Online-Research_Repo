<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<style>
#admin-sidebar-overlay {
    display: none;
}
@media (max-width: 1023px) {
    #admin-sidebar-overlay.active {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.4);
        z-index: 39;
    }
}
</style>
<div id="admin-sidebar-overlay"></div>
<aside id="admin-sidebar" class="w-72 bg-gradient-to-b from-blue-900 to-blue-800 text-white min-h-screen p-6 shadow-xl fixed inset-y-0 left-0 z-40 transform -translate-x-full lg:relative lg:translate-x-0 transition-transform duration-300 ease-in-out overflow-y-auto max-h-screen">
    <div class="text-center mb-8">
        <img src="Bnhslogo.png" alt="School Logo" class="h-20 w-auto mx-auto rounded-full border-2 border-yellow-300">
        <h2 class="mt-4 text-2xl font-bold">Admin Panel</h2>
        <button id="close-admin-sidebar-btn" class="lg:hidden text-white hover:text-yellow-300 absolute top-6 right-6">
            <i class="fas fa-times text-2xl"></i>
        </button>
    </div>
    <ul class="space-y-3">
        <li><a href="admin_dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-home mr-3"></i> Dashboard</a></li>
        <li><a href="research_approvals.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-book mr-3"></i> Research Approvals</a></li>
        <li><a href="archived_research.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-archive mr-3"></i> Archived Research</a></li>
        <li><a href="verify_students.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition relative">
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
        </a></li>
        <li><a href="manage_subadmins.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-users-cog mr-3"></i> Manage Sub-Admins</a></li>
        <li><a href="repository.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-database mr-3"></i> Research Repository</a></li>
        <li><a href="view_students.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-user-graduate mr-3"></i> View All Students</a></li>
        <li><a href="announcements.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-bullhorn mr-3"></i> Announcements</a></li>
        <!-- New: Upload Research Project -->
        <li><a href="admin_upload_research.php" class="flex items-center p-3 rounded-lg hover:bg-blue-700 transition"><i class="fas fa-upload mr-3"></i> Upload Research Project</a></li>
        <li><a href="admin_logout.php" class="flex items-center p-3 rounded-lg hover:bg-red-700 text-red-200"><i class="fas fa-sign-out-alt mr-3"></i> Logout</a></li>
    </ul>
</aside>
<!-- Mobile sidebar toggle button -->
<button id="open-admin-sidebar-btn" class="fixed top-4 left-4 z-50 bg-blue-900 text-white p-2 rounded-full shadow-lg lg:hidden">
    <i class="fas fa-bars text-2xl"></i>
</button>
<script>
// Sidebar open/close logic for mobile
const adminSidebar = document.getElementById('admin-sidebar');
const openAdminBtn = document.getElementById('open-admin-sidebar-btn');
const closeAdminBtn = document.getElementById('close-admin-sidebar-btn');
const adminOverlay = document.getElementById('admin-sidebar-overlay');

function openAdminSidebar() {
    adminSidebar.classList.remove('-translate-x-full');
    adminOverlay.classList.add('active');
}
function closeAdminSidebar() {
    adminSidebar.classList.add('-translate-x-full');
    adminOverlay.classList.remove('active');
}

openAdminBtn.addEventListener('click', openAdminSidebar);
closeAdminBtn.addEventListener('click', closeAdminSidebar);
adminOverlay.addEventListener('click', closeAdminSidebar);

// Ensure sidebar is visible on large screens
window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) {
        adminSidebar.classList.remove('-translate-x-full');
        adminOverlay.classList.remove('active');
    } else {
        adminSidebar.classList.add('-translate-x-full');
    }
});
</script>