<?php
session_start();
header("Content-Type: application/javascript; charset=utf-8");
?>

document.addEventListener("DOMContentLoaded", function () {
    const chatbotContainer = document.getElementById("chatbotContainer");
    const messagesDiv = document.getElementById("chatMessages");
    const chatbotIcon = document.getElementById("chatbotIcon");
    let textChao = localStorage.getItem('textChao') === 'true';

    // Khôi phục trạng thái chatbot khi tải lại trang
    function restoreChatbotState() {
        // Khôi phục trạng thái hiển thị (đóng/mở)
        const isVisible = localStorage.getItem('chatbotVisible') === 'true';
        chatbotContainer.style.display = isVisible ? "flex" : "none";
        chatbotIcon.style.display = isVisible ? "none" : "flex";

        // Khôi phục lịch sử chat
        const chatHistory = JSON.parse(localStorage.getItem('chatHistory') || '[]');
        if (chatHistory.length > 0) {
            messagesDiv.innerHTML = chatHistory.join('');
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        } else if (!textChao) {
            loiChaoDauTien();
        }
    }

    // Hiển thị lời chào lần đầu
    function loiChaoDauTien() {
        if (!textChao && messagesDiv) {
            // Lấy tên người dùng từ session PHP
            const userName = '<?php echo isset($_SESSION["user_name"]) ? addslashes($_SESSION["user_name"]) : ""; ?>';
            const greeting = userName ?
                `Chào bạn ${userName}! Mình là chatbot của Cái Tiệm Bánh. Bạn cần tư vấn gì ạ? 😊` :
                `Chào bạn! Mình là chatbot của Cái Tiệm Bánh. Bạn cần tư vấn gì ạ? 😊`;
                
            const welcomeMessage = `<div class="message bot-message">${greeting}</div>`;
            messagesDiv.innerHTML += welcomeMessage;
            updateChatHistory(welcomeMessage);
            localStorage.setItem('textChao', 'true');
            textChao = true;
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }
    }

    // Cập nhật lịch sử chat vào localStorage
    function updateChatHistory(messageHTML) {
        const chatHistory = JSON.parse(localStorage.getItem('chatHistory') || '[]');
        chatHistory.push(messageHTML);
        localStorage.setItem('chatHistory', JSON.stringify(chatHistory));
    }

    // Chức năng đóng/mở chatbot
    function toggleChatbot() {
        const isVisible = chatbotContainer.style.display === "none" || chatbotContainer.style.display === "";
        chatbotContainer.style.display = isVisible ? "flex" : "none";
        chatbotIcon.style.display = isVisible ? "none" : "flex";
        localStorage.setItem('chatbotVisible', isVisible);
        if (isVisible && !textChao) {
            loiChaoDauTien();
        }
    }

    // Thu nhỏ chatbot
    function minimizeChatbot() {
        chatbotContainer.style.display = "none";
        chatbotIcon.style.display = "flex";
        localStorage.setItem('chatbotVisible', 'false');
    }

    // Gửi tin nhắn
    async function sendMessage() {
        const input = document.getElementById("chatInput");
        const message = input.value.trim();
        const sendButton = document.getElementById("sendMessage");

        if (!message) return;

        input.value = '';
        input.disabled = true;
        sendButton.disabled = true;

        const userMessage = `<div class="message user-message">${message}</div>`;
        messagesDiv.innerHTML += userMessage;
        updateChatHistory(userMessage);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;

        // Thêm chỉ báo đang gõ
        const loadingId = 'typing-indicator';
        const loadingMessage = `<div id="${loadingId}" class="message bot-message"><div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div></div>`;
        messagesDiv.innerHTML += loadingMessage;
        messagesDiv.scrollTop = messagesDiv.scrollHeight;

        try {
            // QUAN TRỌNG: Đường dẫn tới file xử lý backend
            const response = await fetch('chatbot/chatbot.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message })
            });

            // Xóa chỉ báo đang gõ
            const loadingElement = document.getElementById(loadingId);
            if (loadingElement) loadingElement.remove();

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            const replyText = data.reply ? data.reply.replace(/\n/g, '<br>') : 'Xin lỗi, có lỗi xảy ra.';
            let botMessage = `<div class="message bot-message">${replyText}</div>`;
            messagesDiv.innerHTML += botMessage;
            updateChatHistory(botMessage);

        } catch (error) {
            console.error('Lỗi khi gửi tin nhắn:', error);
            const errorMessage = `<div class="message error-message">Xin lỗi, đã có lỗi xảy ra. Vui lòng thử lại sau.</div>`;
            messagesDiv.innerHTML += errorMessage;
            updateChatHistory(errorMessage);
        } finally {
            input.disabled = false;
            sendButton.disabled = false;
            input.focus();
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }
    }

    // Làm mới cuộc trò chuyện
    function resetChat() {
        messagesDiv.innerHTML = '';
        localStorage.removeItem('chatHistory');
        localStorage.removeItem('textChao');
        textChao = false;
        loiChaoDauTien();
    }

    // Gắn các sự kiện
    chatbotIcon.addEventListener("click", toggleChatbot);
    document.getElementById("closeChatbot").addEventListener("click", minimizeChatbot);
    document.getElementById("sendMessage").addEventListener("click", sendMessage);
    document.getElementById("chatInput").addEventListener("keypress", (e) => {
        if (e.key === "Enter") sendMessage();
    });

    // Tạo và thêm nút reset vào header
    const chatbotHeader = document.querySelector('.chatbot-header');
    const resetButton = document.createElement('button');
    resetButton.type = 'button';
    resetButton.className = 'btn-reset';
    resetButton.id = 'resetChat';
    resetButton.innerHTML = '<i class="fas fa-redo-alt"></i>';
    chatbotHeader.insertBefore(resetButton, document.getElementById('closeChatbot'));
    document.getElementById("resetChat").addEventListener("click", resetChat);

    // Khôi phục trạng thái khi trang được tải
    restoreChatbotState();
});
