<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];

    // Handle image upload
    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = __DIR__ . '/../../../uploads/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true); // create uploads folder if not exists
        }

        $fileName = time() . '_' . basename($_FILES['image']['name']);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $imagePath = '/farmhub/uploads/' . $fileName; // Save relative path for DB
        } else {
            $message = "Image upload failed.";
        }
    }

    // Insert crop details into DB
    if (empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO crops (farmer_id, name, description, quantity, price, image) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$_SESSION['user_id'], $name, $description, $quantity, $price, $imagePath])) {
            $message = "Product added successfully!";
        } else {
            $message = "Failed to add product.";
        }
    }
}

include __DIR__ . '/../../../includes/header.php';
?>

<div class="container">
    <h2>Upload New Crop</h2>
    <?php if($message) echo "<p class='message'>$message</p>"; ?>
    <form method="POST" enctype="multipart/form-data">
        <label>Crop Name</label>
        <input type="text" name="name" required>

        <label>Description</label>
        <textarea name="description" required></textarea>

        <label>Quantity</label>
        <input type="number" name="quantity" required>

        <label>Price</label>
        <input type="number" name="price" step="0.01" required>

        <label>Upload Image</label>
        <input type="file" name="image" accept="image/*">

        <button type="submit">Add Product</button>
    </form>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
