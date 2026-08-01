<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
verify_csrf();
ensure_product_engagement_schema();

$user = current_user();
$userId = (int) $user['user_id'];
$action = $_POST['action'] ?? '';
$productId = (int) ($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    flash('error', 'Product not found.');
    redirect('products.php');
}

$backToReviews = 'product.php?id=' . $productId . '#reviews';
$backToQa = 'product.php?id=' . $productId . '#qa';

if ($action === 'review') {
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $title = trim($_POST['review_title'] ?? '');
    $body = trim($_POST['review_body'] ?? '');
    $verifiedPurchase = user_has_purchased_product($userId, $productId);

    if (!$verifiedPurchase) {
        flash('error', 'Only customers who purchased this product can write a review.');
        redirect($backToReviews);
    }

    $exists = db()->prepare('SELECT 1 FROM product_reviews WHERE product_id = ? AND user_id = ?');
    $exists->execute([$productId, $userId]);
    if ($exists->fetchColumn()) {
        flash('error', 'You have already reviewed this product.');
        redirect($backToReviews);
    }

    try {
        $imagePath = isset($_FILES['review_image']) ? save_review_image_upload($_FILES['review_image']) : null;
        db()->prepare(
            'INSERT INTO product_reviews (product_id, user_id, rating, title, body, review_image, verified_purchase)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $productId,
            $userId,
            $rating,
            $title,
            $body,
            $imagePath,
            1,
        ]);
        flash('success', 'Your review has been submitted.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect($backToReviews);
}

if ($action === 'review_vote') {
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $vote = (int) ($_POST['vote'] ?? 0);
    $vote = $vote >= 0 ? 1 : -1;

    $stmt = db()->prepare(
        'SELECT review_id FROM product_reviews WHERE review_id = ? AND product_id = ? AND user_id != ?'
    );
    $stmt->execute([$reviewId, $productId, $userId]);
    if ($stmt->fetchColumn()) {
        db()->prepare(
            'INSERT INTO product_review_votes (review_id, user_id, vote)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE vote = VALUES(vote)'
        )->execute([$reviewId, $userId, $vote]);
        flash('success', 'Thanks for your feedback.');
    }
    redirect($backToReviews);
}

if ($action === 'question') {
    $body = trim($_POST['question_body'] ?? '');
    if ($body === '') {
        flash('error', 'Please enter your question.');
    } else {
        db()->prepare('INSERT INTO product_qna (product_id, user_id, body) VALUES (?, ?, ?)')
            ->execute([$productId, $userId, $body]);
        flash('success', 'Your question has been posted.');
    }
    redirect($backToQa);
}

if ($action === 'answer') {
    if (!is_admin()) {
        flash('error', 'Only admin can answer product questions.');
        redirect($backToQa);
    }
    $questionId = (int) ($_POST['question_id'] ?? 0);
    $body = trim($_POST['answer_body'] ?? '');
    $stmt = db()->prepare('SELECT qna_id FROM product_qna WHERE qna_id = ? AND product_id = ? AND parent_id IS NULL');
    $stmt->execute([$questionId, $productId]);

    if (!$stmt->fetchColumn()) {
        flash('error', 'Question not found.');
    } elseif ($body === '') {
        flash('error', 'Please enter an answer.');
    } else {
        db()->prepare('INSERT INTO product_qna (product_id, user_id, parent_id, body) VALUES (?, ?, ?, ?)')
            ->execute([$productId, $userId, $questionId, $body]);
        flash('success', 'Answer posted.');
    }
    redirect($backToQa);
}

flash('error', 'Invalid action.');
redirect('product.php?id=' . $productId);
