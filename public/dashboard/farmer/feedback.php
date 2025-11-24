<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

include __DIR__ . '/../../../includes/header.php';
?>

<div class="container">
    <h2>Submit Feedback</h2>
    <form method="POST" action="process_feedback.php">
        <textarea name="feedback" placeholder="Your feedback..." required></textarea>
        <button type="submit">Submit</button>
    </form>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
