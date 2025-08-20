<!-- Mobile Menu Button -->
<div class="lg:hidden bg-blue-primary p-4 flex justify-between items-center shadow-md z-50">
    <div class="flex items-center">
        <img src="Bnhslogo.png" alt="Logo" class="h-10 w-auto mr-3">
        <h2 class="text-white font-bold">Student Portal</h2>
    </div>
    <button id="open-student-sidebar-btn" class="text-white">
        <i class="fas fa-bars text-xl"></i>
    </button>
</div>

<style>
#student-sidebar-overlay {
    display: none;
}
@media (max-width: 1023px) {
    #student-sidebar-overlay.active {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.4);
        z-index: 49;
    }
}
</style>
<div id="student-sidebar-overlay"></div>

<!-- Sidebar -->
<aside id="sidebar" class="lg:w-64 xl:w-72 bg-blue-secondary text-white min-h-screen lg:min-h-full p-5 fixed lg:static inset-0 z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out sidebar-transition">
    <div class="flex items-center justify-between mb-8 lg:mb-10">
        <div class="flex items-center">
            <img src="Bnhslogo.png" alt="Logo" class="h-12 w-auto mr-3">
            <h2 class="text-xl font-bold">Student Portal</h2>
        </div>
        <button id="close-student-sidebar-btn" class="lg:hidden text-white">
            <i class="fas fa-times text-xl"></i>
        </button>
    </div>
    
    <nav class="space-y-2">
        <a href="#profile" class="nav-link flex items-center p-3 rounded-lg transition-all duration-200 hover:bg-blue-primary hover:shadow-md">
            <i class="fas fa-user-circle mr-3 text-lg"></i>
            <span>Profile</span>
        </a>
        <a href="#welcome" class="nav-link flex items-center p-3 rounded-lg transition-all duration-200 hover:bg-blue-primary hover:shadow-md">
            <i class="fas fa-home mr-3 text-lg"></i>
            <span>Welcome</span>
        </a>
        <a href="#upload-research" class="nav-link flex items-center p-3 rounded-lg transition-all duration-200 hover:bg-blue-primary hover:shadow-md">
            <i class="fas fa-upload mr-3 text-lg"></i>
            <span>Upload Research</span>
        </a>
        <a href="#submissions" class="nav-link flex items-center p-3 rounded-lg transition-all duration-200 hover:bg-blue-primary hover:shadow-md">
            <i class="fas fa-list mr-3 text-lg"></i>
            <span>My Submissions</span>
        </a>
        <a href="repository.php?strand=all" class="nav-link flex items-center p-3 rounded-lg transition-all duration-200 hover:bg-blue-primary hover:shadow-md">
            <i class="fas fa-book mr-3 text-lg"></i>
            <span>Research Repository</span>
        </a>
        <a href="logout.php" class="nav-link flex items-center p-3 rounded-lg mt-6 bg-red-700 hover:bg-red-800 transition-all duration-200">
            <i class="fas fa-sign-out-alt mr-3 text-lg"></i>
            <span>Logout</span>
        </a>
    </nav>
</aside>

<script>
// Sidebar open/close logic for mobile
const studentSidebar = document.getElementById('sidebar');
const openStudentBtn = document.getElementById('open-student-sidebar-btn');
const closeStudentBtn = document.getElementById('close-student-sidebar-btn');
const studentOverlay = document.getElementById('student-sidebar-overlay');

function openStudentSidebar() {
    studentSidebar.classList.remove('-translate-x-full');
    studentOverlay.classList.add('active');
    document.body.classList.add('overflow-hidden');
}
function closeStudentSidebar() {
    studentSidebar.classList.add('-translate-x-full');
    studentOverlay.classList.remove('active');
    document.body.classList.remove('overflow-hidden');
}

openStudentBtn.addEventListener('click', openStudentSidebar);
closeStudentBtn.addEventListener('click', closeStudentSidebar);
studentOverlay.addEventListener('click', closeStudentSidebar);

// Ensure sidebar is visible on large screens
window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) {
        studentSidebar.classList.remove('-translate-x-full');
        studentOverlay.classList.remove('active');
        document.body.classList.remove('overflow-hidden');
    } else {
        studentSidebar.classList.add('-translate-x-full');
    }
});
</script>