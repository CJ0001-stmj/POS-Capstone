// ============ Admin AI Chatbot widget (ai-dashboard.php) ============
// Floating button -> panel. Keeps conversation in memory only (resets
// on reload, no persistence needed) and sends the last few turns back
// to ai-chatbot.php each time so the reply stays in context.

function escapeHtmlChat(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

// Very small formatter: escape everything, then turn "- " lines into a
// bullet list and keep line breaks. No third-party markdown lib needed
// for the short replies this endpoint returns.
function formatChatReply(text) {
    const lines = (text || '').split('\n');
    let html = '';
    let inList = false;
    for (const raw of lines) {
        const line = raw.trim();
        if (line.startsWith('- ')) {
            if (!inList) { html += '<ul class="chat-bullets">'; inList = true; }
            html += `<li>${escapeHtmlChat(line.slice(2))}</li>`;
        } else {
            if (inList) { html += '</ul>'; inList = false; }
            if (line !== '') html += `<p>${escapeHtmlChat(line)}</p>`;
        }
    }
    if (inList) html += '</ul>';
    return html || '<p></p>';
}

const chatToggleBtn  = document.getElementById('aiChatToggle');
const chatPanel       = document.getElementById('aiChatPanel');
const chatCloseBtn    = document.getElementById('aiChatClose');
const chatMessages    = document.getElementById('aiChatMessages');
const chatForm        = document.getElementById('aiChatForm');
const chatInput       = document.getElementById('aiChatInput');
const chatSendBtn     = document.getElementById('aiChatSend');

let chatHistory = []; // [{role: 'user'|'assistant', text: string}]
let chatOpened  = false;

function scrollChatToBottom() {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

function appendMessage(role, text, { isError = false } = {}) {
    const bubble = document.createElement('div');
    bubble.className = `chat-bubble chat-${role}${isError ? ' chat-error' : ''}`;
    bubble.innerHTML = role === 'assistant' ? formatChatReply(text) : `<p>${escapeHtmlChat(text)}</p>`;
    chatMessages.appendChild(bubble);
    scrollChatToBottom();
}

function appendTypingIndicator() {
    const bubble = document.createElement('div');
    bubble.className = 'chat-bubble chat-assistant chat-typing';
    bubble.id = 'aiChatTyping';
    bubble.innerHTML = '<span></span><span></span><span></span>';
    chatMessages.appendChild(bubble);
    scrollChatToBottom();
}
function removeTypingIndicator() {
    document.getElementById('aiChatTyping')?.remove();
}

chatToggleBtn?.addEventListener('click', async () => {
    chatPanel.classList.toggle('open');
    if (chatPanel.classList.contains('open') && !chatOpened) {
        chatOpened = true;
        await loadSavedHistory();
        chatInput.focus();
    }
});
chatCloseBtn?.addEventListener('click', () => chatPanel.classList.remove('open'));

// Pull past turns from the server (survives refresh + logout/login,
// unlike the old in-memory-only history) and render them. Falls back
// to the greeting if there's nothing saved yet.
async function loadSavedHistory() {
    try {
        const res = await fetch('/ai-chatbot.php');
        const data = await res.json();
        if (res.ok && data.ok && Array.isArray(data.history) && data.history.length) {
            data.history.forEach((turn) => {
                appendMessage(turn.role === 'assistant' ? 'assistant' : 'user', turn.text);
                chatHistory.push({ role: turn.role, text: turn.text });
            });
            return;
        }
    } catch (err) {
        // fall through to greeting below
    }
    appendMessage('assistant', "Hi! Ask me about today's sales, stock, voided sales, the order/reservation queue, restock requests, or staff activity — I'll pull straight from your current numbers.");
}

chatForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = chatInput.value.trim();
    if (!message) return;

    appendMessage('user', message);
    chatHistory.push({ role: 'user', text: message });
    chatInput.value = '';
    chatInput.disabled = true;
    chatSendBtn.disabled = true;
    appendTypingIndicator();

    try {
        const res = await fetch('/ai-chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message, history: chatHistory.slice(-8) }),
        });
        const data = await res.json();
        removeTypingIndicator();

        if (!res.ok || !data.ok) {
            appendMessage('assistant', data.error || "Couldn't get a reply. Try again.", { isError: true });
            return;
        }

        appendMessage('assistant', data.reply);
        chatHistory.push({ role: 'assistant', text: data.reply });
    } catch (err) {
        removeTypingIndicator();
        appendMessage('assistant', "Couldn't reach the server. Try again.", { isError: true });
    } finally {
        chatInput.disabled = false;
        chatSendBtn.disabled = false;
        chatInput.focus();
    }
});