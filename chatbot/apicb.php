<!-- File: chatbot.php - Copy toàn bộ vào file này -->
    <?php include 'config/config.php';
?>

<!-- CSS cho Chatbot -->
<style>
/* Animation cho chatbot */
@keyframes gradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
}

@keyframes pulse-ring {
    0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
    70% { box-shadow: 0 0 0 20px rgba(34, 197, 94, 0); }
    100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.chatbot-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 9999;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

/* Nút mở chatbot */
.chatbot-button {
    position: relative;
    width: 70px;
    height: 70px;
    border-radius: 50%;
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    border: none;
    cursor: pointer;
    box-shadow: 0 8px 30px rgba(34, 197, 94, 0.4);
    animation: float 3s ease-in-out infinite, pulse-ring 2s infinite;
    transition: all 0.3s ease;
}

.chatbot-button:hover {
    transform: scale(1.1);
    box-shadow: 0 12px 40px rgba(34, 197, 94, 0.6);
}

.chatbot-button svg {
    width: 36px;
    height: 36px;
    color: white;
}

.chatbot-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: linear-gradient(135deg, #ef4444, #ec4899);
    color: white;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
    animation: float 2s ease-in-out infinite;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
}

/* Cửa sổ chat */
.chatbot-window {
    width: 420px;
    height: 680px;
    background: white;
    border-radius: 24px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    animation: fadeIn 0.4s ease;
}

.chatbot-window.minimized {
    width: 380px;
    height: 80px;
}

/* Header */
.chatbot-header {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    background-size: 200% 200%;
    animation: gradientShift 8s ease infinite;
    color: white;
    padding: 20px;
    position: relative;
    overflow: hidden;
}

.chatbot-header-content {
    position: relative;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.chatbot-avatar {
    width: 48px;
    height: 48px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.chatbot-avatar svg {
    width: 28px;
    height: 28px;
    color: #22c55e;
}

.chatbot-info {
    flex: 1;
    margin-left: 16px;
}

.chatbot-title {
    font-size: 20px;
    font-weight: bold;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.chatbot-status {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    opacity: 0.9;
    margin-top: 4px;
}

.status-dot {
    width: 8px;
    height: 8px;
    background: #86efac;
    border-radius: 50%;
    animation: float 2s ease-in-out infinite;
}

.chatbot-controls {
    display: flex;
    gap: 8px;
}

.chatbot-controls button {
    width: 36px;
    height: 36px;
    border: none;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    color: white;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chatbot-controls button:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: scale(1.1);
}

/* Messages */
.chatbot-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 100%);
    background-image: radial-gradient(circle at 20px 20px, rgba(34, 197, 94, 0.05) 1px, transparent 0);
    background-size: 40px 40px;
}

.chatbot-messages::-webkit-scrollbar {
    width: 6px;
}

.chatbot-messages::-webkit-scrollbar-thumb {
    background: #22c55e;
    border-radius: 3px;
}

.message {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
    animation: fadeIn 0.3s ease;
}

.message.user {
    flex-direction: row-reverse;
}

.message-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.message.bot .message-avatar {
    background: linear-gradient(135deg, #22c55e, #16a34a);
}

.message.user .message-avatar {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
}

.message-avatar svg {
    width: 18px;
    height: 18px;
    color: white;
}

.message-content {
    max-width: 80%;
}

.message-bubble {
    padding: 12px 16px;
    border-radius: 16px;
    font-size: 14px;
    line-height: 1.6;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    white-space: pre-line;
}

.message.bot .message-bubble {
    background: white;
    border-top-left-radius: 4px;
    color: #1f2937;
}

.message.user .message-bubble {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    border-top-right-radius: 4px;
    color: white;
    margin-left: auto;
}

.message-time {
    font-size: 11px;
    color: #9ca3af;
    margin-top: 4px;
    padding: 0 8px;
}

.message.user .message-time {
    text-align: right;
}

/* Typing indicator */
.typing-indicator {
    display: flex;
    gap: 4px;
    padding: 12px 16px;
}

.typing-dot {
    width: 8px;
    height: 8px;
    background: #22c55e;
    border-radius: 50%;
    animation: float 1.4s ease-in-out infinite;
}

.typing-dot:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-dot:nth-child(3) {
    animation-delay: 0.4s;
}

/* Quick buttons */
.quick-buttons {
    padding: 16px;
    background: linear-gradient(to right, #f0fdf4, #ecfdf5);
    border-top: 1px solid #d1fae5;
    display: flex;
    gap: 8px;
    overflow-x: auto;
}

.quick-buttons::-webkit-scrollbar {
    height: 4px;
}

.quick-button {
    padding: 10px 16px;
    background: white;
    border: 2px solid #bbf7d0;
    border-radius: 20px;
    color: #16a34a;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 6px;
}

.quick-button:hover {
    background: #22c55e;
    color: white;
    border-color: #22c55e;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
}

/* Input */
.chatbot-input {
    padding: 20px;
    background: white;
    border-top: 1px solid #e5e7eb;
}

.input-wrapper {
    display: flex;
    gap: 12px;
}

.chatbot-input input {
    flex: 1;
    padding: 14px 20px;
    border: 2px solid #e5e7eb;
    border-radius: 24px;
    font-size: 14px;
    outline: none;
    transition: all 0.3s;
}

.chatbot-input input:focus {
    border-color: #22c55e;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
}

.send-button {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    border: none;
    border-radius: 50%;
    color: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
}

.send-button:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 16px rgba(34, 197, 94, 0.4);
}

.send-button:disabled {
    background: #d1d5db;
    cursor: not-allowed;
    box-shadow: none;
}

.send-button svg {
    width: 20px;
    height: 20px;
}

.chatbot-footer {
    text-align: center;
    padding: 8px;
    font-size: 11px;
    color: #9ca3af;
}

/* Responsive */
@media (max-width: 768px) {
    .chatbot-window {
        width: 100vw;
        height: 100vh;
        border-radius: 0;
        bottom: 0;
        right: 0;
    }
    
    .chatbot-container {
        bottom: 16px;
        right: 16px;
    }
}

/* Hidden class */
.hidden {
    display: none !important;
}
</style>

<!-- HTML Chatbot -->
<div class="chatbot-container" id="chatbotContainer">
    <!-- Nút mở chatbot -->
    <button class="chatbot-button" id="chatbotButton">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
        </svg>
        <div class="chatbot-badge">AI</div>
    </button>

    <!-- Cửa sổ chat -->
    <div class="chatbot-window hidden" id="chatbotWindow">
        <!-- Header -->
        <div class="chatbot-header">
            <div class="chatbot-header-content">
                <div style="display: flex; align-items: center;">
                    <div class="chatbot-avatar">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="chatbot-info">
                        <h3 class="chatbot-title">
                            AI Nông Sản
                            <svg style="width: 16px; height: 16px;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                        </h3>
                        <div class="chatbot-status">
                            <div class="status-dot"></div>
                            <span>Online 24/7 - Powered by Groq</span>
                        </div>
                    </div>
                </div>
                <div class="chatbot-controls">
                    <button id="minimizeBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                        </svg>
                    </button>
                    <button id="closeBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <div class="chatbot-messages" id="chatbotMessages">
            <div class="message bot">
                <div class="message-avatar">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="message-content">
                    <div class="message-bubble">👋 Xin chào! Tôi là trợ lý AI của Thế Giới Nông Sản.

✨ Tôi có thể giúp bạn:
• Tìm sản phẩm nông sản
• Tư vấn đặt hàng
• Thông tin giao hàng
• Giải đáp thắc mắc</div>
                    <div class="message-time" id="firstMessageTime"></div>
                </div>
            </div>
        </div>

        <!-- Quick Buttons -->
        <div class="quick-buttons">
            <button class="quick-button" onclick="sendQuickMessage('Có sản phẩm gì?')">
                🛒 Sản phẩm
            </button>
            <button class="quick-button" onclick="sendQuickMessage('Có khuyến mãi không?')">
                🎁 Khuyến mãi
            </button>
            <button class="quick-button" onclick="sendQuickMessage('Giao hàng như thế nào?')">
                🚚 Giao hàng
            </button>
            <button class="quick-button" onclick="sendQuickMessage('Số điện thoại liên hệ')">
                📞 Liên hệ
            </button>
        </div>

        <!-- Input -->
        <div class="chatbot-input">
            <div class="input-wrapper">
                <input type="text" id="chatInput" placeholder="Nhắn tin với AI..." />
                <button class="send-button" id="sendBtn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                </button>
            </div>
            <div class="chatbot-footer">
                Powered by Groq AI ⚡ Thế Giới Nông Sản 🌿
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Chatbot -->
<script>
// ===== CẤU HÌNH API GROQ =====
const GROQ_API_KEY = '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';

// Kiến thức về website
const websiteData = {
    sanpham: [
        { ten: 'Táo Fuji Hữu Cơ', gia: 45000, xuatxu: 'Đà Lạt' },
        { ten: 'Chuối Tiêu Hữu Cơ', gia: 25000, xuatxu: 'Cần Thơ' },
        { ten: 'Cam Vinh Ngọt', gia: 45000, xuatxu: 'Nghệ An' },
        { ten: 'Cà Rốt Đà Lạt', gia: 28000, xuatxu: 'Đà Lạt' },
        { ten: 'Gạo Lứt Đỏ Hữu Cơ', gia: 18000, xuatxu: 'An Giang' },
        { ten: 'Dầu Dừa Nguyên Chất', gia: 70000, xuatxu: 'Bến Tre' }
    ],
    congty: {
        ten: 'Thế Giới Nông Sản GROUP',
        sdt: '0939.549.024',
        email: 'tran.com@gmail.com',
        diachi: 'Mỹ Tho - Đồng Tháp - Việt Nam'
    },
    giaohang: {
        noithanh: { phi: 25000, thoigian: '1-2 tiếng', mienphitu: 300000 },
        ngoaithanh: { phi: 35000, thoigian: '2-4 tiếng', mienphitu: 500000 }
    }
};

// Context cho AI
const aiContext = `Bạn là trợ lý ảo của Thế Giới Nông Sản - cửa hàng nông sản hữu cơ uy tín tại Việt Nam.

THÔNG TIN CÔNG TY:
- Tên: ${websiteData.congty.ten}
- Hotline: ${websiteData.congty.sdt}
- Email: ${websiteData.congty.email}
- Địa chỉ: ${websiteData.congty.diachi}

SẢN PHẨM:
${websiteData.sanpham.map(sp => `- ${sp.ten}: ${sp.gia.toLocaleString('vi-VN')}đ/kg (${sp.xuatxu})`).join('\n')}

GIAO HÀNG:
- Nội thành: ${websiteData.giaohang.noithanh.phi.toLocaleString('vi-VN')}đ (${websiteData.giaohang.noithanh.thoigian})
- Miễn phí ship từ ${websiteData.giaohang.noithanh.mienphitu.toLocaleString('vi-VN')}đ

Hãy trả lời ngắn gọn, thân thiện bằng tiếng Việt. Sử dụng emoji phù hợp.`;

// Khởi tạo
document.addEventListener('DOMContentLoaded', function() {
    initChatbot();
});

function initChatbot() {
    const button = document.getElementById('chatbotButton');
    const windowEl = document.getElementById('chatbotWindow');
    const closeBtn = document.getElementById('closeBtn');
    const minimizeBtn = document.getElementById('minimizeBtn');
    const sendBtn = document.getElementById('sendBtn');
    const input = document.getElementById('chatInput');
    
    // Hiển thị thời gian tin nhắn đầu tiên
    document.getElementById('firstMessageTime').textContent = getCurrentTime();
    
    // Mở chatbot
    button.addEventListener('click', function() {
        button.classList.add('hidden');
        windowEl.classList.remove('hidden');
    });
    
    // Đóng chatbot
    closeBtn.addEventListener('click', function() {
        windowEl.classList.add('hidden');
        button.classList.remove('hidden');
    });
    
    // Thu nhỏ
    minimizeBtn.addEventListener('click', function() {
        windowEl.classList.toggle('minimized');
    });
    
    // Gửi tin nhắn
    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') sendMessage();
    });
}

function getCurrentTime() {
    const now = new Date();
    return now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
}

function sendQuickMessage(text) {
    document.getElementById('chatInput').value = text;
    sendMessage();
}

async function sendMessage() {
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    
    if (!message) return;
    
    // Thêm tin nhắn người dùng
    addMessage(message, 'user');
    input.value = '';
    
    // Hiển thị typing
    showTyping();
    
    // Lấy câu trả lời
    const response = await getResponse(message);
    
    // Xóa typing và hiển thị câu trả lời
    hideTyping();
    addMessage(response, 'bot');
}

function addMessage(text, type) {
    const messagesDiv = document.getElementById('chatbotMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
    
    const avatarSVG = type === 'bot' ? 
        `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>` :
        `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>`;
    
    messageDiv.innerHTML = `
        <div class="message-avatar">${avatarSVG}</div>
        <div class="message-content">
            <div class="message-bubble">${text}</div>
            <div class="message-time">${getCurrentTime()}</div>
        </div>
    `;
    
    messagesDiv.appendChild(messageDiv);
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
}

function showTyping() {
    const messagesDiv = document.getElementById('chatbotMessages');
    const typingDiv = document.createElement('div');
    typingDiv.id = 'typingIndicator';
    typingDiv.className = 'message bot';
    typingDiv.innerHTML = `
        <div class="message-avatar">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
        </div>
        <div class="message-content">
            <div class="message-bubble">
                <div class="typing-indicator">
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
            </div>
        </div>
    `;
    messagesDiv.appendChild(typingDiv);
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
}

function hideTyping() {
    const typing = document.getElementById('typingIndicator');
    if (typing) typing.remove();
}

// Trả lời nhanh
function getQuickResponse(input) {
    const text = input.toLowerCase();
    
    // Chào hỏi
    if (text.match(/^(hi|hello|chào|xin chào|hey)/)) {
        return '👋 Xin chào! Tôi có thể giúp gì cho bạn?\n\n💡 Gợi ý:\n• "Có sản phẩm gì?"\n• "Giá táo bao nhiêu?"\n• "Giao hàng thế nào?"\n• "Số điện thoại là gì?"';
    }
    
    // Sản phẩm cụ thể
    const sp = websiteData.sanpham.find(p => text.includes(p.ten.toLowerCase()));
    if (sp) {
        return `🍎 ${sp.ten}\n💵 Giá: ${sp.gia.toLocaleString('vi-VN')}đ\n📍 Xuất xứ: ${sp.xuatxu}\n\n✅ Hữu cơ 100%, an toàn sức khỏe\n📞 Đặt hàng: ${websiteData.congty.sdt}`;
    }
    
    // Danh sách sản phẩm
    if (text.match(/(sản phẩm|sp|có gì|bán gì)/)) {
        let list = '🛒 Sản phẩm nổi bật:\n\n';
        websiteData.sanpham.forEach((sp, i) => {
            list += `${i+1}. ${sp.ten} - ${sp.gia.toLocaleString('vi-VN')}đ\n`;
        });
        return list + '\n💡 Nhắn tên sản phẩm để xem chi tiết!';
    }
    
    // Giá cả
    if (text.match(/(giá|bao nhiêu)/)) {
        return '💰 Bảng giá:\n\n' + 
            websiteData.sanpham.map((sp, i) => `${i+1}. ${sp.ten}: ${sp.gia.toLocaleString('vi-VN')}đ`).join('\n');
    }
    
    // Giao hàng
    if (text.match(/(giao hàng|ship|vận chuyển)/)) {
        return `🚚 Thông tin giao hàng:\n\n📍 Nội thành: ${websiteData.giaohang.noithanh.phi.toLocaleString('vi-VN')}đ (${websiteData.giaohang.noithanh.thoigian})\n📍 Ngoại thành: ${websiteData.giaohang.ngoaithanh.phi.toLocaleString('vi-VN')}đ (${websiteData.giaohang.ngoaithanh.thoigian})\n\n✅ Miễn phí từ ${websiteData.giaohang.noithanh.mienphitu.toLocaleString('vi-VN')}đ`;
    }
    
    // Liên hệ
    if (text.match(/(liên hệ|sdt|số điện thoại|phone)/)) {
        return `📞 Thông tin liên hệ:\n\n☎️ Hotline: ${websiteData.congty.sdt}\n📧 Email: ${websiteData.congty.email}\n🏢 Địa chỉ: ${websiteData.congty.diachi}`;
    }
    
    // Đặt hàng
    if (text.match(/(đặt hàng|mua|order)/)) {
        return '🛍️ Hướng dẫn đặt hàng:\n\n1️⃣ Vào trang Cửa hàng\n2️⃣ Chọn sản phẩm và số lượng\n3️⃣ Thêm vào giỏ hàng\n4️⃣ Thanh toán (VNPAY, MoMo, COD)\n\n📞 Hoặc gọi: ' + websiteData.congty.sdt;
    }
    
    // Khuyến mãi
    if (text.match(/(khuyến mãi|giảm giá|ưu đãi)/)) {
        return '🎉 Ưu đãi hiện tại:\n\n🔥 Giảm 10% đơn đầu\n🚚 Free ship từ 300k\n🎁 Tích điểm đổi quà\n💝 Combo rau củ -15%\n\n📞 Gọi ngay: ' + websiteData.congty.sdt;
    }
    
    return null;
}

// Gọi API Groq AI
async function getGroqAI(input) {
    try {
        const response = await fetch('https://api.groq.com/openai/v1/chat/completions', {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${GROQ_API_KEY}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                model: 'llama-3.1-8b-instant',
                messages: [
                    {
                        role: 'system',
                        content: aiContext
                    },
                    {
                        role: 'user',
                        content: input
                    }
                ],
                temperature: 0.7,
                max_tokens: 300
            })
        });
        
        if (!response.ok) {
            console.error('API Error:', response.status);
            return null;
        }
        
        const data = await response.json();
        return data.choices[0].message.content.trim();
    } catch (error) {
        console.error('Groq Error:', error);
        return null;
    }
}

// Hàm chính lấy response
async function getResponse(input) {
    // Thử trả lời nhanh trước
    const quickResp = getQuickResponse(input);
    if (quickResp) return quickResp;
    
    // Dùng Groq AI
    if (GROQ_API_KEY) {
        const aiResp = await getGroqAI(input);
        if (aiResp) return aiResp;
    }
    
    // Fallback nếu API lỗi
    return `🤔 Tôi chưa hiểu câu hỏi này.\n\n💡 Bạn có thể hỏi:\n• "Có sản phẩm gì?"\n• "Giá cà rốt bao nhiêu?"\n• "Giao hàng như thế nào?"\n• "Số điện thoại liên hệ"\n\n📞 Hoặc gọi: ${websiteData.congty.sdt}`;
}
</script>