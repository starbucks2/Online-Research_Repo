<?php
session_start();
include 'db.php';

// Check if user is logged in (assuming student_id is in session)
if (!isset($_SESSION['student_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'You must be logged in to submit a review.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $research_id = $_POST['research_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $comment = $_POST['comment'] ?? '';
    $student_id = $_SESSION['student_id'];

    if ($research_id && $rating) {
        try {
            // Check if the user has already reviewed this paper
            $check_stmt = $conn->prepare("SELECT id FROM reviews WHERE research_id = ? AND student_id = ?");
            $check_stmt->execute([$research_id, $student_id]);

            if ($check_stmt->fetch()) {
                // User has already reviewed, update it
                $stmt = $conn->prepare("UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE research_id = ? AND student_id = ?");
                $stmt->execute([$rating, $comment, $research_id, $student_id]);
                $message = 'Your review has been updated.';
            } else {
                // New review
                $stmt = $conn->prepare("INSERT INTO reviews (research_id, student_id, rating, comment) VALUES (?, ?, ?, ?)");
                $stmt->execute([$research_id, $student_id, $rating, $comment]);
                $message = 'Thank you for your review!';
            }

            // Fetch new average rating
            $rating_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as num_ratings FROM reviews WHERE research_id = ?");
            $rating_stmt->execute([$research_id]);
            $rating_data = $rating_stmt->fetch(PDO::FETCH_ASSOC);

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => $message,
                'avg_rating' => round($rating_data['avg_rating'], 1),
                'num_ratings' => $rating_data['num_ratings']
            ]);

        } catch (PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    }
} else {
    header('Location: repository.php');
    exit;
}
?>
