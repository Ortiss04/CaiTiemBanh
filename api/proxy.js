// Đây là nội dung file api/proxy.js

export default async function handler(req, res) {
  // === 1. XỬ LÝ CORS ===
  // Cho phép website của bạn trên InfinityFree gọi API này
  // !! Quan trọng: Thay '*' bằng tên miền InfinityFree của bạn khi chạy thật
  // Ví dụ: 'http://caitiembanh.infinityfree.com'
  res.setHeader('Access-Control-Allow-Origin', '*'); 
  res.setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');

  // Trình duyệt sẽ gửi một yêu cầu OPTIONS "kiểm tra" trước
  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  // === 2. CHỈ CHO PHÉP POST ===
  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'Method Not Allowed' });
  }

  // === 3. LẤY API KEY TỪ BIẾN MÔI TRƯỜNG ===
  // Chúng ta sẽ cài đặt biến này trên Vercel, không lộ key ra ngoài
  const GROQ_API_KEY = process.env.GROQ_API_KEY;

  if (!GROQ_API_KEY) {
    return res.status(500).json({ error: 'API key chưa được cấu hình' });
  }

  // === 4. LẤY DỮ LIỆU TỪ chatbot.js ===
  const { message, history } = req.body;

  if (!message) {
    return res.status(400).json({ error: 'Không có tin nhắn' });
  }

  // === 5. XÂY DỰNG PROMPT ===
  // Prompt hệ thống (System Prompt) giờ sẽ nằm ở đây
  const messages = [
    { 
      role: 'system', 
      content: 'Bạn là trợ lý ảo của "Cái Tiệm Bánh". Hãy thân thiện, nhiệt tình. CHỈ trả lời các câu hỏi liên quan đến tiệm bánh. Từ chối trả lời các câu hỏi không liên quan (như chính trị, lập trình, v.v.).' 
    },
    ...(history || []), // Thêm lịch sử chat (nếu có)
    { role: 'user', content: message } // Thêm tin nhắn mới
  ];

  const groqPayload = {
    model: 'llama3-8b-8192',
    messages: messages,
    temperature: 0.7,
  };

  // === 6. GỌI GROQ API (Từ Vercel, không bị chặn) ===
  try {
    const groqResponse = await fetch('https://api.groq.com/openai/v1/chat/completions', {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${GROQ_API_KEY}`,
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(groqPayload)
    });

    if (!groqResponse.ok) {
      const errorData = await groqResponse.json();
      console.error('Groq API Error:', errorData);
      return res.status(groqResponse.status).json({ error: 'Groq API error', details: errorData });
    }

    const data = await groqResponse.json();
    const botReply = data.choices[0].message.content;

    // === 7. TRẢ KẾT QUẢ VỀ CHO chatbot.js ===
    return res.status(200).json({ reply: botReply });

  } catch (error) {
    console.error('Internal Server Error:', error);
    return res.status(500).json({ error: 'Lỗi máy chủ proxy', details: error.message });
  }
}