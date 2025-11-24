// chatbot.js - FINAL WORKING VERSION
document.addEventListener("DOMContentLoaded", () => {
    const chatInput = document.getElementById("chatInput");
    const chatSend = document.getElementById("chatSend");
    const chatOutput = document.getElementById("chatOutput");

    // Session ID (persistent across reloads)
    let sessionId = localStorage.getItem("farmhub_chat_session");
    if (!sessionId) {
        sessionId = "user_" + Date.now();
        localStorage.setItem("farmhub_chat_session", sessionId);
    }

    const scrollToBottom = () => {
        chatOutput.scrollTop = chatOutput.scrollHeight;
    };

    const addMessage = (sender, text, isHTML = false) => {
        const p = document.createElement("p");
        p.innerHTML = `<strong>${sender}:</strong> ${isHTML ? text : escapeHTML(text)}`;
        chatOutput.appendChild(p);
        scrollToBottom();
    };

    const escapeHTML = (str) => {
        return str.replace(/[&<>"']/g, (tag) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[tag]);
    };

    const sendMessage = async (query) => {
        addMessage("You", query);

        try {
            const response = await fetch("http://127.0.0.1:5000/chat", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ query, session_id: sessionId })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            // Format **bold** text
            let botResponse = (data.response || "No response").replace(/\*\*(.*?)\*\*/g, '<b>$1</b>');
            addMessage("Bot", botResponse, true);

            // Show intent
            if (data.intents && data.intents.length > 0) {
                const intent = data.intents[0];
                const confidence = (intent.probability * 100).toFixed(1);
                addMessage("Bot", `Intent: <i>${intent.intent}</i> (${confidence}% confidence)`, true);
            }
        } catch (err) {
            console.error("Chat error:", err);
            addMessage("Bot", `<span style="color:red;">Error: Could not reach chatbot. Is Flask running?</span>`, true);
        }

        chatInput.value = "";
        chatInput.focus();
    };

    // Send on click
    chatSend.addEventListener("click", () => {
        const query = chatInput.value.trim();
        if (query) sendMessage(query);
    });

    // Send on Enter
    chatInput.addEventListener("keypress", (e) => {
        if (e.key === "Enter") {
            const query = chatInput.value.trim();
            if (query) sendMessage(query);
        }
    });

    // Welcome message
    setTimeout(() => {
        addMessage("Bot", "Hello! Ask me about <b>prices</b>, <b>production</b>, <b>trends</b>, or <b>advice</b>. Try: <i>price of maize</i>", true);
    }, 500);
});