<?php 
session_start();
require_once __DIR__ . '/../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: /farmhub/auth/login.php');
    exit;
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="main-content">
    <h2>Buyer Dashboard</h2>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
    <p>Use the menu to browse products, view orders, make payments, and give feedback.</p>

    <!-- Chatbot -->
    <div id="chatbot-container" style="margin-top: 40px; max-width: 450px;">
        <h3>FarmHub Assistant 🤖</h3>

        <div id="chatbot-response" 
             style="height:250px; overflow-y:auto; background:#f9f9f9; 
                    padding:10px; border:1px solid #ddd; border-radius:6px; margin-bottom:10px;">
            <p><b>Bot:</b> Hi <?php echo htmlspecialchars($_SESSION['username']); ?> 👋! How can I help you today?</p>
        </div>

        <textarea id="chatbot-input" placeholder="Ask something..." 
                  style="width:100%; height:60px; padding:10px; border-radius:6px; border:1px solid #ccc;"></textarea>

        <button id="chatbot-send" 
                style="margin-top:10px; padding:10px; width:100%; background:#28a745; color:#fff; border:none; border-radius:5px;">
            Send
        </button>
    </div>
</div>

<script>
document.getElementById("chatbot-send").addEventListener("click", sendChat);

async function sendChat() {
    let input = document.getElementById("chatbot-input").value.trim();
    if (!input) return;

    let chatBox = document.getElementById("chatbot-response");
    chatBox.innerHTML += `<p><b>You:</b> ${input}</p>`;

    const formData = new FormData();
    formData.append("message", input);

    try {
        const response = await fetch("../api/chatbot_api.php", {
            method: "POST",
            body: formData
        });
        const data = await response.json();

        if (data.prediction) {
            chatBox.innerHTML += `<p><b>Bot:</b> ${data.prediction}</p>`;
        } else {
            chatBox.innerHTML += `<p style='color:red;'><b>Error:</b> ${data.error}</p>`;
        }
    } catch (err) {
        chatBox.innerHTML += `<p style='color:red;'><b>Error:</b> Could not connect to chatbot.</p>`;
    }

    chatBox.scrollTop = chatBox.scrollHeight;
    document.getElementById("chatbot-input").value = "";
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
