<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About | BNHS Online Research Repository</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-image: url('images/bnhsbackground.jpg'); /* Set your background image */
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
    </style>
</head>
<body class="bg-gray-100 flex flex-col min-h-screen">

    <!-- Navigation Bar -->
    <nav class="bg-blue-900 text-white p-4">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <img src="images/Bnhslogo.jpg" alt="BNHS Logo" class="w-10 h-10">
                <h1 class="text-xl font-bold">BNHS Online Research Repository</h1>
            </div>
            <ul class="flex space-x-6">
                <li><a href="index.php" class="hover:text-yellow-300">Home</a></li>
                <li><a href="about.php" class="hover:text-yellow-300">About</a></li>
                <li><a href="login.php" class="hover:text-yellow-300">Login</a></li>
            </ul>
        </div>
    </nav>
    <!-- About Section -->
    <section class="flex-1 flex items-center justify-center p-6">
        <div class="bg-white bg-opacity-80 p-8 rounded-lg shadow-lg max-w-4xl w-full text-center">
            <!-- Logo -->
            <div class="flex justify-center mb-4">
                <img src="images/Bnhslogo.jpg" alt="BNHS Logo" class="h-24 w-24">
            </div>
            <h2 class="text-3xl font-bold text-gray-800 mb-4">About This Platform</h2>
            <p class="text-gray-700 leading-relaxed">
                This Web-Based School Platform with an Integrated Online Research Repository is developed for Senior High School students at Becuran National High School. It allows students to submit and access research papers online, enhancing academic collaboration.
            </p>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white text-center p-4 mt-auto">
        <p>&copy; <?= date("Y"); ?> Becuran National High School. All rights reserved.</p>
    </footer>

</body>
</html>
