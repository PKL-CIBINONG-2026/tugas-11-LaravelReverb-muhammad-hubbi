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

    const conversationChannel = window.Echo.channel(`conversation.${currentConversation}`);
    conversationChannel.listen('.MessageSent', (message) => {
        if (list.querySelector(`[data-message-id="${message.id}"]`)) return;

        if (message.sender_type === 'guest') showNotification(message);
        const item = document.createElement('li');
        item.dataset.messageId = message.id;
        const isGuest = message.sender_type === 'guest';
        const isBot = message.sender_type === 'bot';
        item.className = `w-fit max-w-[85%] whitespace-pre-wrap break-words rounded-xl px-4 py-3 text-sm ${isGuest ? 'self-start bg-amber-100' : (isBot ? 'self-end bg-violet-100 text-violet-900' : 'self-end bg-slate-100 text-slate-800')}`;
        const sender = document.createElement('span');
        sender.className = 'mb-1 block text-xs text-slate-500';
        sender.textContent = isGuest ? 'Tamu' : (isBot ? 'Bot' : 'CS');
        const body = document.createElement('span');
        body.textContent = message.body.trim();
        item.append(sender, body);
        list.append(item);
        list.scrollTop = list.scrollHeight;
    });

    const updateScheduledCountdowns = () => {
        document.querySelectorAll('[data-countdown][data-send-at]').forEach((element) => {
            const remaining = Math.max(0, Math.floor((new Date(element.dataset.sendAt).getTime() - Date.now()) / 1000));
            const hours = Math.floor(remaining / 3600);
            const minutes = Math.floor((remaining % 3600) / 60);
            const seconds = remaining % 60;
            element.textContent = `${hours}j ${minutes}m ${seconds}d`;
            if (remaining === 0) element.closest('[data-scheduled-message-id]')?.classList.add('opacity-60');
        });
    };

    conversationChannel.listen('.ScheduledMessageCreated', (scheduledMessage) => {
        let scheduledList = document.getElementById('scheduled-message-list');
        if (!scheduledList) {
            const section = document.createElement('section');
            section.className = 'border-t border-slate-200 bg-slate-50 px-4 py-3 sm:px-5';
            section.setAttribute('aria-label', 'Pesan terjadwal');
            const heading = document.createElement('h3');
            heading.className = 'mb-2 text-sm font-semibold';
            heading.textContent = 'Pesan terjadwal';
            scheduledList = document.createElement('ul');
            scheduledList.id = 'scheduled-message-list';
            scheduledList.className = 'grid gap-2';
            section.append(heading, scheduledList);
            list.parentElement.append(section);
        }

        if (scheduledList.querySelector(`[data-scheduled-message-id="${scheduledMessage.id}"]`)) return;
        const item = document.createElement('li');
        item.dataset.scheduledMessageId = scheduledMessage.id;
        item.className = 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm';
        const details = document.createElement('div');
        details.className = 'min-w-0';
        const body = document.createElement('p');
        body.className = 'break-words';
        body.textContent = scheduledMessage.body;
        const time = document.createElement('p');
        time.className = 'text-xs text-slate-500';
        time.append('Terkirim dalam ');
        const countdown = document.createElement('span');
        countdown.dataset.countdown = '';
        countdown.dataset.sendAt = scheduledMessage.send_at;
        time.append(countdown);
        details.append(body, time);

        const cancelForm = document.createElement('form');
        cancelForm.method = 'post';
        cancelForm.action = window.scheduledMessageCancelUrl.replace('__ID__', scheduledMessage.id);
        cancelForm.addEventListener('submit', (event) => {
            if (!window.confirm('Batalkan jadwal pesan ini?')) event.preventDefault();
        });
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const token = document.createElement('input');
        token.type = 'hidden'; token.name = '_token'; token.value = csrf ?? '';
        const method = document.createElement('input');
        method.type = 'hidden'; method.name = '_method'; method.value = 'DELETE';
        const cancelButton = document.createElement('button');
        cancelButton.className = 'rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50';
        cancelButton.textContent = 'Batalkan';
        cancelForm.append(token, method, cancelButton);
        item.append(details, cancelForm);
        scheduledList.append(item);
        updateScheduledCountdowns();
    }).listen('.ScheduledMessageCancelled', (scheduledMessage) => {
        document.querySelector(`[data-scheduled-message-id="${scheduledMessage.id}"]`)?.remove();
    }).listen('.MessageSent', (message) => {
        if (message.sender_type === 'agent') document.querySelector(`[data-scheduled-message-id="${message.scheduled_message_id}"]`)?.remove();
    });

    updateScheduledCountdowns();
    window.setInterval(updateScheduledCountdowns, 1000);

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

const conversationList = document.getElementById('conversation-list');

window.Echo.channel('agent-dashboard').listen('.ConversationStarted', (conversation) => {
    if (!conversationList || conversationList.querySelector(`[data-conversation-uuid="${conversation.uuid}"]`)) return;

    document.getElementById('conversation-empty')?.remove();
    const item = document.createElement('li');
    const link = document.createElement('a');
    link.dataset.conversationUuid = conversation.uuid;
    link.className = 'block rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100';
    link.href = `/agent/conversations/${conversation.uuid}`;
    link.textContent = conversation.guest_name;
    item.append(link);
    conversationList.prepend(item);

    window.Echo.channel(`conversation.${conversation.uuid}`).listen('.MessageSent', (message) => {
        if (message.sender_type === 'guest') showNotification(message);
    });
});
