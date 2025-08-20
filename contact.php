<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact | BNHS Online Research Repository</title>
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
                <li><a href="repository.php" class="hover:text-yellow-300">Research Repository</a></li>
                <li><a href="login.php" class="hover:text-yellow-300">Login</a></li>
            </ul>
        </div>
    </nav>
  

    <!-- Contact Information -->
    <section class="mt-8 text-center">
        <div class="bg-white bg-opacity-90 p-6 rounded-lg shadow-lg max-w-3xl w-full mx-auto">
            <h3 class="text-2xl font-bold text-gray-800 mb-3">School Contact Information</h3>
            <p class="text-gray-700"><strong>📍 Address:</strong> Becuran Sta.Rita Pampanga, Pampanga, Philippines</p>
            <p class="text-gray-700"><strong>📞 Phone:</strong> +63 912 345 6789</p>
            <p class="text-gray-700"><strong>📧 Email:</strong> <a href="mailto:info@bnhs.edu.ph" class="text-blue-600 hover:underline">info@bnhs.edu.ph</a></p>
            <p class="text-gray-700"><strong>🌐 Website:</strong> <a href="https://www.bnhs.edu.ph" class="text-blue-600 hover:underline">www.bnhs.edu.ph</a></p>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white text-center p-4 mt-auto">
        <p>&copy; <?= date("Y"); ?> Becuran National High School. All rights reserved.</p>
    </footer>

</body>
</html>
