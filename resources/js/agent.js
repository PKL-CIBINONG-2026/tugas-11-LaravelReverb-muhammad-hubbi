import './echo';

const notificationToggle = document.getElementById('notification-toggle');
const notificationPanel = document.getElementById('notification-panel');
const notificationList = document.getElementById('notification-list');
const notificationCount = document.getElementById('notification-count');
let unreadNotifications = 0;

notificationToggle?.addEventListener('click', () => {
    const isExpanded = notificationToggle.getAttribute('aria-expanded') === 'true';
    notificationToggle.setAttribute('aria-expanded', String(!isExpanded));
    notificationPanel?.classList.toggle('hidden', isExpanded);
    if (!isExpanded) {
        unreadNotifications = 0;
        if (notificationCount) {
            notificationCount.textContent = '0';
            notificationCount.classList.add('hidden');
        }
    }
});

function showNotification(message) {
    if (!notificationList) return;

    document.getElementById('notification-empty')?.remove();
    const item = document.createElement('li');
    item.className = 'rounded-md px-2 py-2 hover:bg-slate-50';
    item.textContent = `Pesan baru: ${message.body}`;
    notificationList.prepend(item);

    unreadNotifications += 1;
    if (notificationCount) {
        notificationCount.textContent = String(unreadNotifications);
        notificationCount.classList.remove('hidden');
    }
}

const list = document.getElementById('agent-messages');
const currentConversation = window.chatConversation;

if (currentConversation && list) {
    const form = list.parentElement.querySelector('form[action*="/send"]');

    window.Echo.channel(`conversation.${currentConversation}`).listen('.MessageSent', (message) => {
        if (list.querySelector(`[data-message-id="${message.id}"]`)) return;

        if (message.sender_type === 'guest') showNotification(message);
        const item = document.createElement('li');
        item.dataset.messageId = message.id;
        item.className = 'rounded bg-slate-100 p-3';
        item.textContent = `${message.sender_type}: ${message.body}`;
        list.append(item);
        list.scrollTop = list.scrollHeight;
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = form.elements.body;
        const button = form.querySelector('button[type="submit"], button:not([type])');
        if (!input.value.trim() || button?.disabled) return;

        if (button) button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Pesan gagal dikirim.');
            input.value = '';
        } catch (error) {
            form.submit();
        } finally {
            if (button) button.disabled = false;
        }
    });
}

document.querySelectorAll('[data-conversation-uuid]').forEach((link) => {
    const conversationUuid = link.dataset.conversationUuid;
    if (conversationUuid === currentConversation) return;

    window.Echo.channel(`conversation.${conversationUuid}`).listen('.MessageSent', (message) => {
        if (message.sender_type === 'guest') showNotification(message);
    });
});
