<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    $stmt = $pdo->prepare("UPDATE users SET latitude=?, longitude=? WHERE id=?");
    if ($stmt->execute([$latitude, $longitude, $_SESSION['user_id']])) {
        $message = "Location updated!";
    } else {
        $message = "Failed to update location.";
    }
}

include __DIR__ . '/../../../includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<div class="container">
    <h2>Pin Your Farm Location</h2>
    <?php if($message) echo "<p class='message'>$message</p>"; ?>

    <div id="map" style="height: 400px;"></div>

    <form method="POST">
        <label>Latitude</label>
        <input type="text" id="latitude" name="latitude" required readonly>

        <label>Longitude</label>
        <input type="text" id="longitude" name="longitude" required readonly>

        <button type="submit">Save Location</button>
    </form>
</div>

<script>
    // Default location (Kenya as center)
    var map = L.map('map').setView([0.0236, 37.9062], 6);

    // Load OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // Draggable marker
    var marker = L.marker([0.0236, 37.9062], {draggable:true}).addTo(map);

    marker.on('dragend', function(e) {
        var coords = marker.getLatLng();
        document.getElementById('latitude').value = coords.lat;
        document.getElementById('longitude').value = coords.lng;
    });
</script>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
