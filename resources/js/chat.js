import './echo';

const $ = (id) => document.getElementById(id);
const state = { conversation: null, known: new Set(), channel: null };
const request = async (url, options = {}) => {
    await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
    const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, ...options.headers }, ...options });
    if (!response.ok) throw new Error((await response.json()).message ?? 'Permintaan gagal.');
    return response.json();
};
function addMessage(message) {
    if (state.known.has(message.uuid ?? message.id)) return;
    state.known.add(message.uuid ?? message.id);
    const item = document.createElement('li');
    item.className = `max-w-[85%] rounded-xl p-3 ${message.sender_type === 'guest' ? 'ml-auto bg-amber-100' : 'bg-slate-100'}`;
    item.textContent = message.body;
    $('messages').append(item);
    $('messages').scrollTop = $('messages').scrollHeight;
}
async function sync() {
    if (!state.conversation) return;
    const result = await request(`/api/chat/conversations/${state.conversation.uuid}/messages?after=${state.lastSequence ?? 0}`);
    result.data.data.forEach((message) => { addMessage(message); state.lastSequence = Math.max(state.lastSequence ?? 0, message.sequence); });
}
async function connect() {
    try {
        const { data } = await request('/api/chat/conversations/current');
        if (data) await showConversation(data);
    } catch { $('registration').classList.remove('hidden'); }
}
async function showConversation(conversation) {
    state.conversation = conversation;
    $('registration').classList.add('hidden'); $('messages').classList.remove('hidden'); $('composer').classList.remove('hidden');
    await sync();
    window.Echo.private(`conversation.${conversation.uuid}`, { guards: ['guest'] }).listen('.MessageSent', (message) => { addMessage(message); state.lastSequence = Math.max(state.lastSequence ?? 0, message.sequence); }).listen('.ConversationUpdated', (update) => { if (update.status === 'closed') { $('composer').classList.add('hidden'); $('closed').classList.remove('hidden'); } });
    $('connection').textContent = 'Terhubung';
}
$('start-chat').addEventListener('click', async () => { try { const result = await request('/api/chat/conversations', { method: 'POST', body: JSON.stringify({ name: $('guest-name').value }) }); await showConversation(result.data.conversation); result.data.messages.forEach(addMessage); } catch (error) { alert(error.message); } });
$('composer').addEventListener('submit', async (event) => { event.preventDefault(); const body = $('message-body').value.trim(); if (!body) return; try { const result = await request(`/api/chat/conversations/${state.conversation.uuid}/messages`, { method: 'POST', body: JSON.stringify({ body, client_message_uuid: crypto.randomUUID() }) }); addMessage(result.data); $('message-body').value = ''; await sync(); } catch (error) { alert(error.message); } });
$('new-chat').addEventListener('click', async () => { state.conversation = null; state.known.clear(); state.lastSequence = 0; $('messages').replaceChildren(); $('closed').classList.add('hidden'); try { const result = await request('/api/chat/conversations', { method: 'POST', body: JSON.stringify({}) }); await showConversation(result.data.conversation); result.data.messages.forEach(addMessage); } catch (error) { alert(error.message); } });
window.Echo.connector.pusher.connection.bind('state_change', (state) => { $('connection').textContent = state.current === 'connected' ? 'Terhubung' : 'Menghubungkan kembali…'; if (state.current === 'connected') sync().catch(() => {}); });
connect();
