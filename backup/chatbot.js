// chatbot.js - ĐÃ SỬA LẠI ĐỂ GỌI PROXY (AN TOÀN)

document.addEventListener("DOMContentLoaded", () => {
    
    // !!! THAY BẰNG URL VERCEL PROXY CỦA BẠN ĐÃ TẠO Ở BƯỚC TRƯỚC !!!
    const PROXY_URL = 'https://api-chatbot-5bqvvb0yf-thuans-projects-49faee49.vercel.app';
    
    // Elements (chatbot.php được load vào #chatbotFrame)
    const frame = document.getElementById("chatbotFrame");
    const chatbotContainer = () => frame.querySelector("#chatbotContainer");
    const chatMessagesEl = () => frame.querySelector("#chatMessages");
    const chatInputEl = () => frame.querySelector("#chatInput");
    const sendBtnEl = () => frame.querySelector("#sendMessage");
    const closeBtnEl = () => frame.querySelector("#closeChatbot");
    const resetBtnEl = () => frame.querySelector("#resetChat");

    // Lịch sử chat (để gửi cho API)
    let chatHistory = [];

    // Tải lịch sử từ localStorage (cả HTML và object)
    function loadHistory() {
        const el = chatMessagesEl();
        if (!el) return;

        const savedHistory = JSON.parse(localStorage.getItem("chatHistory") || "[]");
        
        // reset
        chatHistory = [];
        el.innerHTML = "";

        if (savedHistory.length === 0) {
            // Nếu không có gì, thêm lời chào
            const greetingMsg = { role: 'assistant', content: 'Chào bạn! Mình là chatbot của Cái Tiệm Bánh 😊' };
            const greetingHtml = `<div class="message bot-message">${escapeHtml(greetingMsg.content)}</div>`;
            el.innerHTML = greetingHtml;
            chatHistory.push(greetingMsg);
            localStorage.setItem("chatHistory", JSON.stringify([greetingMsg]));
        } else {
            // Tải lại lịch sử
            savedHistory.forEach(msg => {
                const html = `<div class="message ${msg.role === 'user' ? 'user-message' : 'bot-message'}">${escapeHtml(msg.content)}</div>`;
                el.insertAdjacentHTML("beforeend", html);
                chatHistory.push(msg); // Nạp vào biến chatHistory
            });
        }
        el.scrollTop = el.scrollHeight;
    }

    // helper: append message (cả HTML và object)
    function appendMessage(role, content) {
        const el = chatMessagesEl();
        if (!el) return;

        // 1. Thêm vào object history
        const message = { role, content };
        chatHistory.push(message);

        // 2. Thêm vào HTML
        const html = `<div class="message ${role === 'user' ? 'user-message' : 'bot-message'}">${escapeHtml(content)}</div>`;
        el.insertAdjacentHTML("beforeend", html);
        el.scrollTop = el.scrollHeight;
        
        // 3. Lưu vào localStorage
        // Lấy lịch sử cũ, thêm cái mới
        const savedHistory = JSON.parse(localStorage.getItem("chatHistory") || "[]");
        savedHistory.push(message);
        localStorage.setItem("chatHistory", JSON.stringify(savedHistory));
    }


    function setUpEventHandlers() {
        // ... (Code này của bạn đã tốt, giữ nguyên) ...
        const input = chatInputEl();
        const send = sendBtnEl();
        const close = closeBtnEl();
        const reset = resetBtnEl();

        if (!input || !send || !close) {
            console.error("Chatbot elements not found!");
            return;
        }

        send.addEventListener("click", sendMessage);
        input.addEventListener("keypress", (e) => {
            if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                send.click();
            }
        });
        close.addEventListener("click", () => {
            frame.style.display = "none";
            document.getElementById("chatbotIcon").style.display = "flex";
            localStorage.setItem("chatVisible", "false");
        });
        if (reset) {
            reset.addEventListener("click", () => {
                localStorage.removeItem("chatHistory");
                loadHistory(); // Tải lại (sẽ tự động thêm lời chào)
            });
        }
    }

    async function sendMessage() {
        const input = chatInputEl();
        const btn = sendBtnEl();
        if (!input || !btn) return;
        const text = input.value.trim();
        if (!text) return;

        const userInput = text; // Lưu lại
        input.value = "";
        input.disabled = true;
        btn.disabled = true;

        // 1. Hiển thị tin nhắn người dùng
        appendMessage('user', userInput);

        // 2. Hiển thị loading
        const loadingId = "loading-" + Date.now();
        const el = chatMessagesEl();
        el.insertAdjacentHTML("beforeend", `<div id="${loadingId}" class="message bot-message">Đang trả lời...</div>`);
        el.scrollTop = el.scrollHeight;

        try {
            // 3. Chuẩn bị payload cho Proxy
            const payload = {
                message: userInput,
                // Gửi lịch sử chat (trừ tin nhắn cuối cùng của user)
                // Proxy (Groq) sẽ hiểu ngữ cảnh
                history: chatHistory.slice(0, -1) 
            };

            // 4. GỌI VERCEL PROXY (An toàn)
            const res = await fetch(PROXY_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });

            // 5. Xóa loading
            const loadEl = frame.querySelector("#" + loadingId);
            if (loadEl) loadEl.remove();

            if (!res.ok) {
                const errData = await res.json();
                throw new Error(errData.error || 'Lỗi từ proxy');
            }

            const data = await res.json();
            
            // 6. Hiển thị kết quả từ Proxy
            const reply = data?.reply;
            if (reply) {
                // Thêm phản hồi của bot vào history và hiển thị
                appendMessage('assistant', reply); 
            } else {
                appendMessage('assistant', 'Bot chưa trả lời được. Vui lòng thử lại.');
                console.error("Proxy response error:", data);
            }
        } catch (err) {
            console.error(err);
            const loadEl = frame.querySelector("#" + loadingId);
            if (loadEl) loadEl.remove();
            appendMessage('assistant', `Lỗi kết nối: ${err.message}. Vui lòng thử lại.`);
        } finally {
            if (input) input.disabled = false;
            if (btn) btn.disabled = false;
            input.focus();
        }
    }

    function escapeHtml(str) {
        // ... (Code này của bạn đã tốt, giữ nguyên) ...
        return String(str)
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#039;");
    }

    // Called after chatbot.php has been injected into frame
    function initAfterLoad() {
        setUpEventHandlers();
        // restore visibility
        const visible = localStorage.getItem("chatVisible") === "true";
        if (visible) {
            frame.style.display = "block";
            document.getElementById("chatbotIcon").style.display = "none";
        }
        loadHistory();
    }

    // Poll until the chatbot HTML is loaded
    const pollInterval = setInterval(() => {
        // ... (Code này của bạn đã tốt, giữ nguyên) ...
        if (!document.getElementById("chatbotFrame")) return;
        const f = document.getElementById("chatbotFrame");
        if (f.innerHTML.trim().length === 0) return;
        
        clearInterval(pollInterval);
        if (!localStorage.getItem("chatVisible")) localStorage.setItem("chatVisible", "false");
        
        initAfterLoad(); // Khởi chạy sau khi HTML đã load
    }, 200);
});