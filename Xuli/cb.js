document.addEventListener("DOMContentLoaded", function () {
    const chatbot = document.getElementById("chatbotContainer");
    const messagesDiv = document.getElementById("chatMessages");
    const toggleBtn = document.querySelector(".btn-phone");
    const chatbotIcon = document.getElementById("chatbotIcon");
    let textChao = localStorage.getItem('textChao') === 'true';

    // 1. Khôi phục trạng thái (Giữ nguyên)
    function restoreChatbotState() {
        const isVisible = localStorage.getItem('chatbotVisible') === 'true';
        
        if (isVisible) {
            chatbot.style.display = "flex";
            chatbotIcon.style.display = "none";
        } else {
            chatbot.style.display = "none";
            chatbotIcon.style.display = "flex";
        }

        const chatHistory = JSON.parse(localStorage.getItem('chatHistory') || '[]');
        if (chatHistory.length > 0) {
            messagesDiv.innerHTML = chatHistory.join('');
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        } else if (!textChao) {
            loiChaoDauTien();
        }
    }

    // 2. Lời chào (Giữ nguyên)
    function loiChaoDauTien() {
        if (!textChao && messagesDiv) {
            const greeting = `Chào bạn! Mình là chatbot của Cái Tiệm Bánh 🍰. Mình có thể giúp gì cho bạn hôm nay? (Hỏi giá bánh, danh mục, hoặc địa chỉ...) 😊`;   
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

    // 3. Bật/Tắt Chatbot
    function toggleChatbot() {
        const isHidden = chatbot.style.display === "none" || chatbot.style.display === "";
        if (isHidden) {
            chatbot.style.display = "flex";
            chatbotIcon.style.display = "none";
            localStorage.setItem('chatbotVisible', 'true');
            if (!textChao) loiChaoDauTien();
        } else {
            minimizeChatbot();
        }
    }

    function minimizeChatbot() {
        chatbot.style.display = "none";
        chatbotIcon.style.display = "flex";
        localStorage.setItem('chatbotVisible', 'false');
    }

    // 4. HÀM GỬI TIN NHẮN (Đã cập nhật System Prompt chi tiết)
    async function sendMessage() {
        const input = document.getElementById("chatInput");
        const message = input.value.trim();
        const sendButton = document.getElementById("sendMessage");

        if (!message) return;

        // UI: Khóa nút gửi
        input.value = '';
        input.disabled = true;
        sendButton.disabled = true;

        // UI: Hiện tin nhắn khách
        const userMessage = `<div class="message user-message">${message}</div>`;
        messagesDiv.innerHTML += userMessage;
        updateChatHistory(userMessage);

        // UI: Hiện loading
        const loadingId = Date.now();
        const loadingMessage = `<div id="loadingMessage${loadingId}" class="message bot-message">Đang trả lời...</div>`;
        messagesDiv.innerHTML += loadingMessage;
        messagesDiv.scrollTop = messagesDiv.scrollHeight;

        try {
            // --- BƯỚC A: LẤY DỮ LIỆU TỪ DATABASE (PHP) ---
            const formData = new FormData();
            formData.append('message', message);
            
            // Gọi file PHP (Chỉ để tìm sản phẩm, không gọi AI)
            const dbResponse = await fetch('chatbot/chatbot.php', { 
                method: 'POST', 
                body: formData 
            });
            
            let productContext = "";
            let productImages = [];

            if (dbResponse.ok) {
                try {
                    const dbData = await dbResponse.json();
                    productContext = dbData.context || "";
                    productImages = dbData.images || [];
                } catch (e) {
                    console.log("Lỗi đọc JSON từ PHP:", e);
                }
            }

            // --- BƯỚC B: CẤU HÌNH SYSTEM PROMPT (KỊCH BẢN) ---
            // Đây là phần bạn vừa chuyển từ PHP sang
            const systemPrompt = `
            Bạn là trợ lý ảo chăm sóc khách hàng của "Cái Tiệm Bánh".
            
            THÔNG TIN VỀ TIỆM:
            - Tên tiệm: Cái Tiệm Bánh
            - Địa chỉ: 123 Đường Bánh Ngọt, Quận 1, TP. Hồ Chí Minh
            - Hotline: (028) 1234-5678
            - Email: thuan02211108@tgu.edu.vn
            - Giờ mở cửa: 8:00 - 22:00 (Tất cả các ngày trong tuần)
            - Dịch vụ: Giao hàng tận nơi, đặt bánh theo yêu cầu.
            - Thanh toán: Tiền mặt, Chuyển khoản (Vietcombank - VANG DUY THUAN).
            
            DANH MỤC BÁNH:
            Bánh Entremet, Bánh Mousse, Sweetin, Flan Gato, Bánh Kem Bắp, Sweetbox.

            HƯỚNG DẪN TRẢ LỜI:
            1. Luôn trả lời thân thiện, nhiệt tình, sử dụng emoji (🍰, 😊, ❤️).
            2. Nếu khách hỏi về danh sách bánh chung chung, hãy liệt kê các danh mục bên trên.
            3. QUAN TRỌNG: Chỉ trả lời chi tiết giá/mô tả sản phẩm dựa trên "DỮ LIỆU TÌM THẤY TỪ KHO" (được cung cấp bên dưới).
            4. Nếu "Dữ liệu tìm thấy từ kho" không có sản phẩm khách hỏi, hãy xin lỗi và gợi ý khách gọi hotline hoặc xem danh mục khác. Đừng tự bịa ra sản phẩm.
            5. Nếu khách hỏi vấn đề không liên quan đến bánh (thời tiết, chính trị...), hãy từ chối khéo léo và quay lại chủ đề bánh.
            `;

            // --- BƯỚC C: GỌI GROQ API ---
            const apiKey = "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"; // Key của bạn
            
            const aiResponse = await fetch("https://api.groq.com/openai/v1/chat/completions", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": `Bearer ${apiKey}`
                },
                body: JSON.stringify({
                    model: "llama-3.3-70b-versatile",
                    messages: [
                        {
                            role: "system",
                            content: systemPrompt
                        },
                        {
                            role: "user",
                            content: `DỮ LIỆU TÌM THẤY TỪ KHO: ${productContext}\n\nCÂU HỎI CỦA KHÁCH: ${message}`
                        }
                    ],
                    temperature: 0.7 // Độ sáng tạo vừa phải
                })
            });

            if (!aiResponse.ok) throw new Error("Lỗi kết nối AI (" + aiResponse.status + ")");

            const aiData = await aiResponse.json();
            const botReply = aiData.choices[0].message.content;

            // Xóa loading
            const loadingEl = document.getElementById(`loadingMessage${loadingId}`);
            if (loadingEl) loadingEl.remove();

            // Hiển thị kết quả
            let contentHtml = botReply.replace(/\n/g, '<br>'); // Xuống dòng

            // Hiển thị ảnh nếu có
            if (productImages.length > 0) {
                productImages.forEach(img => {
                    contentHtml += `<br><img src="${img}" style="max-width: 100%; margin-top: 10px; border-radius: 8px; border: 1px solid #eee;" alt="Ảnh sản phẩm">`;
                });
            }
            
            const botMessageHtml = `<div class="message bot-message">${contentHtml}</div>`;
            messagesDiv.innerHTML += botMessageHtml;
            updateChatHistory(botMessageHtml);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;

        } catch (error) {
            console.error(error);
            const loadingEl = document.getElementById(`loadingMessage${loadingId}`);
            if (loadingEl) loadingEl.remove();
            
            const errorMsg = `<div class="message error-message">Xin lỗi, hệ thống đang bận chút xíu (${error.message}). Bạn thử lại sau nhé!</div>`;
            messagesDiv.innerHTML += errorMsg;
            updateChatHistory(errorMsg);
        } finally {
            input.disabled = false;
            sendButton.disabled = false;
            input.focus();
        }
    }

    function resetChat() {
        messagesDiv.innerHTML = '';
        localStorage.removeItem('chatHistory');
        localStorage.removeItem('textChao');
        textChao = false;
        loiChaoDauTien();
    }

    // 5. Gắn sự kiện (Event Listeners)
    if (toggleBtn) toggleBtn.addEventListener("click", toggleChatbot);
    if (chatbotIcon) chatbotIcon.addEventListener("click", toggleChatbot);
    
    const closeBtn = document.getElementById("closeChatbot");
    if (closeBtn) closeBtn.addEventListener("click", minimizeChatbot);
    
    const sendBtn = document.getElementById("sendMessage");
    if (sendBtn) sendBtn.addEventListener("click", sendMessage);
    
    const chatInput = document.getElementById("chatInput");
    if (chatInput) {
        chatInput.addEventListener("keypress", (e) => {
            if (e.key === "Enter") sendMessage();
        });
    }

    // Nút reset
    const chatbotHeader = document.querySelector('.chatbot-header');
    if (chatbotHeader && !document.getElementById('resetChat')) {
        const resetButton = document.createElement('button');
        resetButton.type = 'button';
        resetButton.className = 'btn-reset';
        resetButton.id = 'resetChat';
        resetButton.innerHTML = '<i class="fas fa-redo-alt"></i>'; 
        
        resetButton.style.background = "none";
        resetButton.style.border = "none";
        resetButton.style.color = "white";
        resetButton.style.cursor = "pointer";
        resetButton.style.marginRight = "10px";

        chatbotHeader.insertBefore(resetButton, document.getElementById('closeChatbot'));
        resetButton.addEventListener("click", resetChat);
    }

    restoreChatbotState();
});