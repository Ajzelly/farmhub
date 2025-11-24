<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$farmer_id = $_SESSION['user_id'];

// Fetch total products
$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM crops WHERE farmer_id = ?");
$stmt->execute([$farmer_id]);
$totalProducts = $stmt->fetch()['total'] ?? 0;

// Fetch pending orders
$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM orders WHERE farmer_id = ? AND status = 'pending'");
$stmt->execute([$farmer_id]);
$pendingOrders = $stmt->fetch()['total'] ?? 0;

include_once __DIR__ . '/../../includes/header.php';
?>

<h1>Welcome, Farmer!</h1>

<div class="stats">
    <p><strong>Total Products:</strong> <?= $totalProducts ?></p>
    <p><strong>Pending Orders:</strong> <?= $pendingOrders ?></p>
</div>

<!-- Chatbot Section -->
<div id="chatbot-container" style="margin-top: 40px; max-width: 450px;">
    <h3>FarmHub Assistant</h3>

    <div id="chatbot-response" 
         style="height:250px; overflow-y:auto; background:#f9f9f9; 
                padding:10px; border:1px solid #ddd; border-radius:6px; margin-bottom:10px; font-size:14px;">
        <p><b>Bot:</b> Hi <?= htmlspecialchars($_SESSION['username']) ?>! What would you like to know today?</p>
    </div>

    <textarea id="chatbot-input" placeholder="Ask about prices, production, trends..." 
              style="width:100%; height:60px; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:14px;"></textarea>

    <button id="chatbot-send" 
            style="margin-top:10px; padding:10px; width:100%; background:#28a745; color:#fff; border:none; border-radius:5px; font-weight:bold;">
        Send
    </button>
</div>

<script>
document.getElementById("chatbot-send").addEventListener("click", sendChat);
document.getElementById("chatbot-input").addEventListener("keypress", (e) => {
    if (e.key === "Enter" && !e.shiftKey) {
        e.preventDefault();
        sendChat();
    }
});

async function sendChat() {
    const input = document.getElementById("chatbot-input");
    const chatBox = document.getElementById("chatbot-response");
    let query = input.value.trim();
    if (!query) return;

    // Add user message
    chatBox.innerHTML += `<p style="margin:8px 0;"><b>You:</b> ${escapeHTML(query)}</p>`;
    input.value = "";

    // Session ID (optional, but helps with context)
    const sessionId = "farmer_<?= $farmer_id ?>_" + Date.now();

    try {
        const response = await fetch("http://127.0.0.1:5000/chat", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ query, session_id: sessionId })
        });

        if (!response.ok) throw new Error("Network error");

        const data = await response.json();
        let botReply = data.response || "No response.";
        botReply = botReply.replace(/\*\*(.*?)\*\*/g, '<b>$1</b>'); // Bold support

        chatBox.innerHTML += `<p style="margin:8px 0; color:#2e7d32;"><b>Bot:</b> ${botReply}</p>`;

        // Optional: Show intent
        if (data.intents && data.intents.length > 0) {
            const intent = data.intents[0];
            const conf = (intent.probability * 100).toFixed(1);
            chatBox.innerHTML += `<p style="margin:4px 0; font-size:12px; color:#666;">
                <i>Intent: ${intent.intent} (${conf}%)</i>
            </p>`;
        }

    } catch (err) {
        console.error(err);
        chatBox.innerHTML += `<p style="color:red; margin:8px 0;"><b>Error:</b> Could not connect to chatbot. Is Flask running on port 5000?</p>`;
    }

    chatBox.scrollTop = chatBox.scrollHeight;
}

// Simple HTML escape
function escapeHTML(str) {
    const div = document.createElement("div");
    div.textContent = str;
    return div.innerHTML;
}
</script>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>