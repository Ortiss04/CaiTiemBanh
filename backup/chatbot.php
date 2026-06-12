<?php header("Content-Type: application/javascript"); ?>

document.addEventListener("DOMContentLoaded", function () {
    const chatbot = document.getElementById("chatbotContainer");
    const messagesDiv = document.getElementById("chatMessages");
    const toggleBtn = document.querySelector(".btn-phone");
    const chatbotIcon = document.getElementById("chatbotIcon");
    let textChao = localStorage.getItem('textChao') === 'true';

    // Khôi phục trạng thái chatbot
    function restoreChatbotState() {
        // Khôi phục trạng thái hiển thị
        const isVisible = localStorage.getItem('chatbotVisible') === 'true';
        chatbot.style.display = isVisible ? "flex" : "none";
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

    function loiChaoDauTien() {
        if (!textChao && messagesDiv) {
            // Lấy tên người dùng từ session nếu có
            const userName = '<?php echo isset($_SESSION["user_name"]) ? $_SESSION["user_name"] : ""; ?>';
            const greeting = userName ? 
                `Chào bạn ${userName}! Mình là chatbot chuyên về bánh ngọt của Cái Tiệm Bánh. Hãy hỏi mình về các loại bánh, giá cả, hoặc bất cứ điều gì liên quan nhé! 😊` :
                `Chào bạn! Mình là chatbot chuyên về bánh ngọt của Cái Tiệm Bánh. Hãy hỏi mình về các loại bánh, giá cả, hoặc bất cứ điều gì liên quan nhé! 😊`;
                
            const welcomeMessage = `<div class="message bot-message">${greeting}</div>`;
            messagesDiv.innerHTML += welcomeMessage;
            updateChatHistory(welcomeMessage);
            localStorage.setItem('textChao', 'true');
            textChao = true;
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }
    }

    function updateChatHistory(message) {
        const chatHistory = JSON.parse(localStorage.getItem('chatHistory') || '[]');
        chatHistory.push(message);
        localStorage.setItem('chatHistory', JSON.stringify(chatHistory));
    }

    function toggleChatbot() {
        const isVisible = chatbot.style.display === "none" || chatbot.style.display === "";
        chatbot.style.display = isVisible ? "flex" : "none";
        chatbotIcon.style.display = isVisible ? "none" : "flex";
        localStorage.setItem('chatbotVisible', isVisible);
        if (isVisible && !textChao) {
            loiChaoDauTien();
        }
    }

    function minimizeChatbot() {
        chatbot.style.display = "none";
        chatbotIcon.style.display = "flex";
        localStorage.setItem('chatbotVisible', 'false');
    }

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

        // Thêm loading message
        const loadingId = Date.now();
        const loadingMessage = `<div id="loadingMessage${loadingId}" class="message bot-message">Đang trả lời...</div>`;
        messagesDiv.innerHTML += loadingMessage;
        messagesDiv.scrollTop = messagesDiv.scrollHeight;

        try {
            const response = await fetch('chatbot/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ message })
            });

            // Xóa loading message
            const loadingElement = document.getElementById(`loadingMessage${loadingId}`);
            if (loadingElement) loadingElement.remove();

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            let botMessage = `<div class="message bot-message">${data.reply}</div>`;
            messagesDiv.innerHTML += botMessage;
            updateChatHistory(botMessage);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;

        } catch (error) {
            console.error('Error:', error);
            const errorMessage = `<div class="message error-message">Xin lỗi, đã có lỗi xảy ra. Vui lòng thử lại sau.</div>`;
            messagesDiv.innerHTML += errorMessage;
            updateChatHistory(errorMessage);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        } finally {
            input.disabled = false;
            sendButton.disabled = false;
        }
    }

    function resetChat() {
        // Xóa nội dung chat
        messagesDiv.innerHTML = '';
        
        // Xóa lịch sử chat trong localStorage
        localStorage.removeItem('chatHistory');
        localStorage.removeItem('textChao');
        textChao = false;
        
        // Reset lại lời chào
        loiChaoDauTien();
    }

    // Gắn các event listeners
    toggleBtn.addEventListener("click", toggleChatbot);
    chatbotIcon.addEventListener("click", toggleChatbot);
    document.getElementById("closeChatbot").addEventListener("click", minimizeChatbot);
    document.getElementById("sendMessage").addEventListener("click", sendMessage);
    document.getElementById("chatInput").addEventListener("keypress", (e) => {
        if (e.key === "Enter") sendMessage();
    });

    // Thay thế phần thêm nút reset
    const chatbotHeader = document.querySelector('.chatbot-header');
    const resetButton = document.createElement('button');
    resetButton.type = 'button';
    resetButton.className = 'btn-reset';
    resetButton.id = 'resetChat';
    resetButton.innerHTML = '<i class="fas fa-redo-alt"></i>';

    // Chèn nút reset vào giữa tiêu đề và nút đóng
    chatbotHeader.insertBefore(resetButton, document.getElementById('closeChatbot'));

    // Thêm event listener cho nút reset
    document.getElementById("resetChat").addEventListener("click", resetChat);

    // Khôi phục trạng thái khi trang được tải
    restoreChatbotState();
});

