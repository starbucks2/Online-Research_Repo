<?php
session_start();
include 'db.php';

// Get strand filter from URL
$strand_filter = $_GET['strand'] ?? 'all';

$research_papers = [];

try {
    // Fetch all approved research (status = 1)
    // Use LEFT JOIN to include admin uploads (student_id = NULL)
    // Also, get average rating and review count
    $query = "SELECT 
                rs.id,
                rs.title,
                rs.year,
                rs.abstract,
                rs.members,
                rs.strand as paper_strand,
                rs.image,
                rs.document,
                rs.submission_date,
                COALESCE(s.firstname, 'Admin Upload') as firstname,
                COALESCE(s.strand, 'Admin') as student_strand,
                AVG(r.rating) as avg_rating,
                COUNT(r.id) as num_reviews
              FROM research_submission rs
              LEFT JOIN students s ON rs.student_id = s.student_id
              LEFT JOIN reviews r ON rs.id = r.research_id
              WHERE rs.status = 1";

    if ($strand_filter !== 'all') {
        $query .= " AND rs.strand = ?";
    }
    
    $query .= " GROUP BY rs.id";

    if ($strand_filter !== 'all') {
        $stmt = $conn->prepare($query);
        $stmt->execute([$strand_filter]);
    } else {
        $stmt = $conn->prepare($query);
        $stmt->execute();
    }

    $research_papers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Fallback: just get research without student data
    try {
        $query = "SELECT * FROM research_submission WHERE status = 1";
        if ($strand_filter !== 'all') {
            $query .= " AND strand = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$strand_filter]);
        } else {
            $stmt = $conn->prepare($query);
            $stmt->execute();
        }
        $research_papers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($research_papers as &$paper) {
            $paper['firstname'] = 'Unknown';
            $paper['student_strand'] = $paper['paper_strand'] ?? 'Unknown';
        }
    } catch (Exception $e2) {
        $research_papers = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Repository | BNHS</title>

    <!-- Google Fonts - Matching Google Scholar -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Roboto', Arial, sans-serif;
            background-color: #f8f9fa;
            color: #202124;
            line-height: 1.6;
        }

        /* Header - Google Scholar Style */
        .scholar-header {
            background-color: white;
            border-bottom: 1px solid #dadce0;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .logo-container .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 500;
            color: #1a73e8;
            text-decoration: none;
        }

        .logo i {
            margin-right: 8px;
            color: #34a853;
        }

        .search-container {
            flex: 1;
            max-width: 600px;
            margin: 0 24px;
            position: relative;
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #70757a;
        }

        .search-box {
            width: 100%;
            padding: 10px 16px 10px 45px;
            border: 1px solid #dfe1e5;
            border-radius: 24px;
            font-size: 16px;
            outline: none;
            transition: box-shadow 0.3s;
        }

        .search-box:focus {
            box-shadow: 0 1px 6px rgba(32, 33, 36, 0.28);
        }

        /* Sidebar Filters */
        .filters {
            width: 240px;
            padding: 20px;
            background: white;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
            align-self: start;
        }

        .filter-title {
            font-size: 14px;
            font-weight: 500;
            color: #5f6368;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-options li {
            list-style: none;
            padding: 8px 0;
            cursor: pointer;
            color: #1a73e8;
            font-size: 14px;
        }

        .filter-options li:hover {
            text-decoration: underline;
        }

        /* Results List */
        .results {
            flex: 1;
            padding: 20px 0;
        }

        .paper-card {
            background: white;
            border: 1px solid #e8e8e8;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            transition: box-shadow 0.2s;
        }

        .paper-card:hover {
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
        }

        .paper-title {
            font-size: 18px;
            font-weight: 500;
            color: #1a0dab;
            text-decoration: none;
        }

        .paper-title:hover {
            text-decoration: underline;
        }

        .paper-meta {
            font-size: 14px;
            color: #70757a;
            margin: 4px 0;
        }

        .paper-abstract {
            font-size: 14px;
            color: #5f6368;
            margin: 8px 0;
            line-height: 1.5;
        }


        .paper-actions {
            font-size: 14px;
            color: #1a73e8;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .paper-actions a {
            display: flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
        }

        .paper-img {
            width: 120px;
            height: 90px;
            object-fit: cover;
            border-radius: 6px;
            margin-left: 16px;
        }


        .paper-row {
            display: flex;
            gap: 16px;
        }

        /* Responsive Styles */
        @media (max-width: 1024px) {
            .container {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
            .content-wrapper {
                flex-direction: column;
                gap: 0;
            }
            .filters {
                width: 100%;
                margin-bottom: 20px;
                border-radius: 8px;
                border: 1px solid #e8e8e8;
                box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            }
            .results {
                padding: 10px 0;
            }
        }
        @media (max-width: 768px) {
            .scholar-header {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
                padding: 10px 8px;
            }
            .logo-container {
                justify-content: center;
                margin-bottom: 6px;
            }
            .search-container {
                margin: 0;
                max-width: 100%;
            }
            .filters {
                padding: 12px;
                font-size: 15px;
            }
            .paper-row {
                flex-direction: column;
                gap: 10px;
            }
            .paper-img {
                width: 100%;
                height: 140px;
                margin-left: 0;
                margin-top: 10px;
            }
            .paper-card {
                padding: 10px;
            }
            .paper-title {
                font-size: 16px;
            }
            .paper-meta, .paper-abstract, .paper-actions {
                font-size: 13px;
            }
        }
        @media (max-width: 480px) {
            .scholar-header {
                font-size: 15px;
                padding: 8px 2px;
            }
            .filters {
                font-size: 14px;
                padding: 8px;
            }
            .paper-title {
                font-size: 15px;
            }
            .paper-img {
                height: 100px;
            }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="scholar-header">
        <div class="logo-container">
            <a href="repository.php" class="logo">
                <i class="fas fa-graduation-cap"></i>
                BNHS Research
            </a>
        </div>
        <button 
    onclick="history.back()" 
    class="ml-4 px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 focus:bg-blue-700 focus:outline-none transition-colors duration-200 flex items-center text-sm font-medium"
    aria-label="Bumalik sa nakaraang pahina">
    <i class="fas fa-arrow-left mr-2"></i>
    <span lang="tl">Back</span>
    <span lang="en" class="hidden">Back</span>
</button>
        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-box" placeholder="Search research papers..." id="searchInput">
        </div>
    </header>

    <div class="container max-w-7xl mx-auto px-4 py-6">
        <div class="content-wrapper flex gap-6">

            <!-- Filters Sidebar -->
            <aside class="filters">
                <h3 class="filter-title">Filter by Strand</h3>
                <ul class="filter-options">
                    <li onclick="filterBy('all')">All Strands</li>
                    <li onclick="filterBy('STEM')">STEM</li>
                    <li onclick="filterBy('ABM')">ABM</li>
                    <li onclick="filterBy('GAS')">GAS</li>
                    <li onclick="filterBy('HUMSS')">HUMSS</li>
                    <li onclick="filterBy('TVL')">TVL</li>
                </ul>
            </aside>

            <!-- Results -->
            <div class="results" id="results">
                <?php if (count($research_papers) > 0): ?>
                    <?php foreach ($research_papers as $paper): ?>
                        <div class="paper-card" data-title="<?= htmlspecialchars(strtolower($paper['title'])) ?>"
                             data-members="<?= htmlspecialchars(strtolower($paper['members'])) ?>"
                             data-strand="<?= htmlspecialchars(strtolower($paper['paper_strand'])) ?>">
                            <div class="paper-row">
                                <div class="flex-1">
                                    <h3>
                                        <a href="<?= !empty($paper['document']) ? (strpos($paper['document'], 'uploads/') === 0 ? htmlspecialchars($paper['document']) : 'uploads/' . htmlspecialchars($paper['document'])) : '#' ?>" target="_blank" class="paper-title">
                                            <?= htmlspecialchars($paper['title']) ?>
                                        </a>
                                    </h3>
                                    <div class="paper-meta">
                                        <?= htmlspecialchars($paper['members']) ?> - <?= htmlspecialchars($paper['year']) ?>
                                        <span class="mx-1">•</span>
                                        <?= htmlspecialchars($paper['student_strand']) ?> Strand
                                        <span class="mx-1">•</span>
                                        Uploaded by <?= htmlspecialchars($paper['firstname']) ?>
                                    </div>
                                     <!-- Rating Display -->
                                    <div class="flex items-center my-2" id="rating-display-<?= $paper['id'] ?>">
                                        <?php
                                        $avg_rating = round($paper['avg_rating'] ?? 0, 1);
                                        $num_reviews = (int)($paper['num_reviews'] ?? 0);
                                        for ($i = 1; $i <= 5; $i++):
                                            if ($i <= $avg_rating): ?>
                                                <i class="fas fa-star text-yellow-400"></i>
                                            <?php elseif ($i - 0.5 <= $avg_rating): ?>
                                                <i class="fas fa-star-half-alt text-yellow-400"></i>
                                            <?php else: ?>
                                                <i class="far fa-star text-yellow-400"></i>
                                            <?php endif;
                                        endfor;
                                        ?>
                                        <span class="ml-2 text-sm text-gray-600">(<?= $num_reviews ?> reviews)</span>
                                    </div>
                                    <p class="paper-abstract"><?= htmlspecialchars($paper['abstract']) ?></p>
                                    <div class="paper-actions">
                                        <?php if (!empty($paper['document'])): ?>
                                            <a href="<?= strpos($paper['document'], 'uploads/') === 0 ? htmlspecialchars($paper['document']) : 'uploads/' . htmlspecialchars($paper['document']) ?>" target="_blank">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        <?php endif; ?>
                                        <a onclick="toggleReviewForm(<?= $paper['id'] ?>)">
                                            <i class="fas fa-comment-dots"></i> Rate
                                        </a>
                                        <a onclick="viewReviews(<?= $paper['id'] ?>)" class="view-reviews-link">
                                            <i class="fas fa-comments"></i> View Comments
                                        </a>
                                        <span><?= date('M j, Y', strtotime($paper['submission_date'])) ?></span>
                                    </div>
                                </div>
                                <!-- Image -->
                                <?php if (!empty($paper['image']) && (file_exists($paper['image']) || file_exists('uploads/' . $paper['image']))): ?>
                                    <img src="<?= strpos($paper['image'], 'uploads/') === 0 ? htmlspecialchars($paper['image']) : 'uploads/' . htmlspecialchars($paper['image']) ?>" alt="Research Image" class="paper-img">
                                <?php else: ?>
                                    <div class="paper-img bg-gray-100 flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                             <!-- Review Form -->
                            <div id="review-form-<?= $paper['id'] ?>" class="hidden mt-4 pt-4 border-t border-gray-200">
                                <h4 class="text-md font-semibold mb-2">Submit Your Review</h4>
                                <form onsubmit="submitReview(event, <?= $paper['id'] ?>)">
                                    <div class="mb-3">
                                        <label class="block text-sm font-medium text-gray-700">Rating</label>
                                        <div class="flex items-center star-rating" data-paper-id="<?= $paper['id'] ?>">
                                            <i class="far fa-star cursor-pointer text-2xl text-yellow-400" data-value="1"></i>
                                            <i class="far fa-star cursor-pointer text-2xl text-yellow-400" data-value="2"></i>
                                            <i class="far fa-star cursor-pointer text-2xl text-yellow-400" data-value="3"></i>
                                            <i class="far fa-star cursor-pointer text-2xl text-yellow-400" data-value="4"></i>
                                            <i class="far fa-star cursor-pointer text-2xl text-yellow-400" data-value="5"></i>
                                            <input type="hidden" name="rating" id="rating-input-<?= $paper['id'] ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="comment-<?= $paper['id'] ?>" class="block text-sm font-medium text-gray-700">Comment (optional)</label>
                                        <textarea name="comment" id="comment-<?= $paper['id'] ?>" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                                    </div>
                                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Submit Review</button>
                                    <p class="text-sm text-red-500 mt-2 hidden" id="review-error-<?= $paper['id'] ?>"></p>
                                </form>
                            </div>
                             <!-- Reviews Modal -->
                            <div id="reviews-modal-<?= $paper['id'] ?>" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center z-50 hidden">
                                <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl mx-4">
                                    <div class="flex justify-between items-center border-b pb-3 mb-3">
                                        <h4 class="text-lg font-semibold">Comments for "<?= htmlspecialchars($paper['title']) ?>"</h4>
                                        <button onclick="closeModal(<?= $paper['id'] ?>)" class="text-gray-500 hover:text-gray-800">&times;</button>
                                    </div>
                                    <div id="reviews-content-<?= $paper['id'] ?>" class="max-h-96 overflow-y-auto">
                                        <!-- Comments will be loaded here -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-folder-open text-6xl mb-4 opacity-50"></i>
                        <h3 class="text-xl">No research papers found</h3>
                        <p>Try adjusting your filter.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Search & Filter Script -->
    <script>
        function filterBy(strand) {
            window.location.href = `repository.php?strand=${strand}`;
        }

        const searchInput = document.getElementById('searchInput');
        const cards = document.querySelectorAll('.paper-card');

        searchInput.addEventListener('input', function () {
            const term = this.value.toLowerCase();

            cards.forEach(card => {
                const title = card.dataset.title;
                const members = card.dataset.members;
                const strand = card.dataset.strand;

                if (title.includes(term) || members.includes(term) || strand.includes(term)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        function toggleReviewForm(paperId) {
            const form = document.getElementById(`review-form-${paperId}`);
            form.classList.toggle('hidden');
        }

        function viewReviews(paperId) {
            const modal = document.getElementById(`reviews-modal-${paperId}`);
            const content = document.getElementById(`reviews-content-${paperId}`);
            
            // Toggle modal visibility
            modal.classList.toggle('hidden');

            // If opening the modal, fetch and display reviews
            if (!modal.classList.contains('hidden')) {
                fetchReviews(paperId);
            }
        }

        function closeModal(paperId) {
            const modal = document.getElementById(`reviews-modal-${paperId}`);
            modal.classList.add('hidden');
        }

        async function fetchReviews(paperId) {
            const content = document.getElementById(`reviews-content-${paperId}`);
            content.innerHTML = '<div class="p-4 text-center"><i class="fas fa-spinner fa-spin"></i> Loading comments...</div>';

            try {
                const response = await fetch('get_reviews.php?research_id=' + paperId);
                const result = await response.json();

                if (result.success) {
                    content.innerHTML = '';

                    result.reviews.forEach(review => {
                        const reviewDiv = document.createElement('div');
                        reviewDiv.classList.add('border-b', 'py-2', 'px-4', 'flex', 'gap-4', 'items-start');

                        reviewDiv.innerHTML = `
                            <div class="flex-shrink-0">
                                <i class="fas fa-user-circle text-gray-400 text-3xl"></i>
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-semibold text-gray-800">${review.firstname} ${review.lastname}</span>
                                    <span class="text-xs text-gray-500">${new Date(review.created_at).toLocaleString()}</span>
                                </div>
                                <div class="flex items-center mt-1">
                                    ${'★'.repeat(review.rating) + '☆'.repeat(5 - review.rating)}
                                </div>
                                <p class="text-sm text-gray-700 mt-1">${review.comment}</p>
                            </div>
                        `;

                        content.appendChild(reviewDiv);
                    });
                } else {
                    content.innerHTML = '<div class="p-4 text-center text-red-500">Failed to load comments.</div>';
                }
            } catch (error) {
                content.innerHTML = '<div class="p-4 text-center text-red-500">Error fetching comments. Please try again later.</div>';
            }
        }

        // Star rating interaction
        document.querySelectorAll('.star-rating').forEach(ratingGroup => {
            const stars = ratingGroup.querySelectorAll('i');
            const ratingInput = document.getElementById(`rating-input-${ratingGroup.dataset.paperId}`);

            stars.forEach(star => {
                star.addEventListener('mouseover', () => {
                    const ratingValue = star.dataset.value;
                    stars.forEach(s => {
                        s.classList.add('far'); // Reset all
                        s.classList.remove('fas');
                        if (s.dataset.value <= ratingValue) {
                            s.classList.remove('far');
                            s.classList.add('fas');
                        }
                    });
                    
                });

                star.addEventListener('mouseout', () => {
                    const currentRating = ratingInput.value || 0;
                    stars.forEach(s => {
                        s.classList.add('far');
                        s.classList.remove('fas');
                        if (s.dataset.value <= currentRating) {
                            s.classList.remove('far');
                            s.classList.add('fas');
                        }
                    });
                });

                star.addEventListener('click', () => {
                    ratingInput.value = star.dataset.value;
                });
            });
        });

        async function submitReview(event, paperId) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            formData.append('research_id', paperId);

            const errorP = document.getElementById(`review-error-${paperId}`);
            errorP.classList.add('hidden');

            try {
                const response = await fetch('submit_review.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok.');
                }

                const result = await response.json();

                if (result.success) {
                    // Update the rating display
                    const ratingDisplay = document.getElementById(`rating-display-${paperId}`);
                    let starsHTML = '';
                    for (let i = 1; i <= 5; i++) {
                        if (i <= result.avg_rating) {
                            starsHTML += '<i class="fas fa-star text-yellow-400"></i>';
                        } else if (i - 0.5 <= result.avg_rating) {
                            starsHTML += '<i class="fas fa-star-half-alt text-yellow-400"></i>';
                        } else {
                            starsHTML += '<i class="far fa-star text-yellow-400"></i>';
                        }
                    }
                    ratingDisplay.innerHTML = `${starsHTML} <span class="ml-2 text-sm text-gray-600">(${result.num_reviews} reviews)</span>`;
                    
                    // Hide the form and maybe show a success message
                    form.reset();
                    document.querySelectorAll(`.star-rating[data-paper-id="${paperId}"] i`).forEach(s => {
                        s.classList.remove('fas');
                        s.classList.add('far');
                    });
                    toggleReviewForm(paperId);
                } else {
                    errorP.textContent = result.message || 'An unknown error occurred.';
                    errorP.classList.remove('hidden');
                }
            } catch (error) {
                errorP.textContent = 'Failed to submit review. Please check your connection.';
                errorP.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>