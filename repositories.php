<?php
session_start();
include 'db.php'; // Database connection

// Fetch approved research (status = 1)
try {
    $stmt = $conn->prepare("SELECT * FROM research_submission WHERE status = 1 ORDER BY year DESC");
    $stmt->execute();
    $researchList = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching research: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Repository | BNHS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">

    <!-- Repository Content -->
    <div class="flex-1 max-w-6xl mx-auto p-6">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Approved Research Repository</h2>

        <?php if (count($researchList) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($researchList as $research): ?>
                    <div class="bg-white shadow-md rounded-md p-4">
                        <?php 
                        // Check if image exists
                        $imagePath = 'uploads/' . $research['image'];
                        $defaultImage = 'images/default-research.jpg';
                        $imageToShow = file_exists($imagePath) ? $imagePath : $defaultImage;
                        ?>
                        <img src="<?= htmlspecialchars($imageToShow); ?>" 
                             alt="Project Image" 
                             class="w-full h-40 object-cover rounded-md mb-3"
                             onerror="this.src='<?= $defaultImage; ?>'">

                        <h3 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($research['title']); ?></h3>
                        <p class="text-sm text-gray-600">Year: <?= $research['year']; ?></p>
                        <p class="text-sm text-gray-700 mt-2">Members: <?= htmlspecialchars($research['members']); ?></p>
                        <p class="text-sm text-gray-700 mt-2"><?= nl2br(htmlspecialchars(substr($research['abstract'], 0, 100))); ?>...</p>
                        
                        <div class="mt-4 flex flex-col space-y-2">
                            <?php 
                            // Check if document exists
                            $documentPath = 'uploads/' . $research['document'];
                            if (file_exists($documentPath)): 
                            ?>
                                <a href="download_research.php?id=<?= $research['id']; ?>" 
                                   class="inline-flex items-center justify-center bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Download Research (PDF)
                                </a>
                            <?php else: ?>
                                <p class="text-red-600 text-sm">Document not available</p>
                            <?php endif; ?>
                            
                            <button onclick="showFullAbstract(<?= htmlspecialchars(json_encode($research['abstract'])); ?>)" 
                                    class="inline-flex items-center justify-center bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700 transition-colors">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                View Full Abstract
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-600 mt-6">No approved research available.</p>
        <?php endif; ?>
    </div>

    <!-- Abstract Modal -->
    <div id="abstractModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg max-w-2xl w-full mx-4">
            <h3 class="text-xl font-bold mb-4">Research Abstract</h3>
            <p id="fullAbstract" class="text-gray-700"></p>
            <button onclick="closeAbstractModal()" class="mt-4 bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                Close
            </button>
        </div>
    </div>

    <!-- Back to Homepage Button -->
    <div class="max-w-6xl mx-auto px-6 mb-6">
        <a href="admin_dashboard.php" class="block text-center bg-green-500 text-white py-2 px-4 rounded-md hover:bg-green-600">
            Back to Dashboard
        </a>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white text-center p-4 mt-auto">
        <p>&copy; <?= date("Y"); ?> Becuran National High School. All rights reserved.</p>
    </footer>

    <script>
    function showFullAbstract(abstract) {
        document.getElementById('fullAbstract').textContent = abstract;
        document.getElementById('abstractModal').classList.remove('hidden');
    }

    function closeAbstractModal() {
        document.getElementById('abstractModal').classList.add('hidden');
    }
    </script>

</body>
</html>