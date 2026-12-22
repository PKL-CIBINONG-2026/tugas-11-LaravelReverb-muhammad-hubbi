import './echo';

const list = document.getElementById('messages');

if (window.chatConversation && list) {
    const form = list.parentElement.querySelector('form[action]');

    window.Echo.channel(`conversation.${window.chatConversation}`).listen('.MessageSent', (message) => {
        if (list.querySelector(`[data-message-id="${message.id}"]`)) return;

        const item = document.createElement('li');
        item.dataset.messageId = message.id;
        const isBot = message.sender_type === 'bot';
        item.className = `w-fit max-w-[85%] whitespace-pre-wrap break-words rounded-xl px-4 py-3 text-sm ${message.sender_type === 'guest' ? 'self-end bg-amber-100' : 'self-start bg-slate-100 text-slate-800'}`;

        if (isBot) {
            const label = document.createElement('span');
            label.className = 'mb-1 block text-xs leading-none text-slate-500';
            label.textContent = 'Bot';
            item.append(label);
        }

        const body = document.createElement('span');
        body.textContent = message.body;
        item.append(body);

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
