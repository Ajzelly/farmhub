<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: /farmhub/auth/login.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = trim($_POST['feedback']);

    $stmt = $pdo->prepare("INSERT INTO feedback (buyer_id, feedback) VALUES (?, ?)");
    if ($stmt->execute([$_SESSION['user_id'], $feedback])) {
        $message = "Feedback submitted successfully!";
    } else {
        $message = "Error submitting feedback.";
    }
}

include __DIR__ . '/../../../includes/header.php';
?>

<div class="main-content">
    <h2>Feedback</h2>
    <?php if($message) echo "<p class='message'>$message</p>"; ?>
    <form method="POST">
        <textarea name="feedback" rows="5" placeholder="Write your feedback..." required></textarea>
        <button type="submit">Submit Feedback</button>
    </form>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
