

// logique du chatbot
document.addEventListener("DOMContentLoaded", () => {
  const btn = document.getElementById('chatButton');
  const win = document.getElementById('chatWindow');
  const input = document.getElementById('chatInput');
  const send = document.getElementById('chatSend');
  const msgs = document.getElementById('chatMessages');

  btn.addEventListener('click', () => {
    win.style.display = (win.style.display === "flex") ? "none" : "flex";
  });

  function addMsg(text, from) {
    const div = document.createElement('div');
    div.className = (from === 'user') ? 'msg-user' : 'msg-bot';
    div.textContent = text;
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
  }

  async function sendMsg() {
    const text = input.value.trim();
    if (!text) return;

    addMsg(text, 'user');
    input.value = "";

    const res = await fetch('/MedAlert/api/chat.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: new URLSearchParams({ message: text })
    });

    const j = await res.json();
    addMsg(j.response, 'bot');
  }

  send.addEventListener('click', sendMsg);
  input.addEventListener('keydown', e => {
    if (e.key === 'Enter') sendMsg();
  });
});
