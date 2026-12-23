import './echo';
import intlTelInput from 'intl-tel-input/intlTelInputWithUtils';
import 'intl-tel-input/styles';

const phoneInput = document.getElementById('phone_number');

if (phoneInput) {
    const phoneError = document.getElementById('phone-number-error');
    const phoneForm = phoneInput.form;
    const iti = intlTelInput(phoneInput, {
        initialCountry: 'id',
        separateDialCode: true,
        nationalMode: true,
        autoPlaceholder: 'aggressive',
        countrySearch: true,
        validationNumberTypes: ['MOBILE', 'FIXED_LINE_OR_MOBILE'],
    });
    const clearError = () => {
        phoneInput.classList.remove('border-red-500', 'focus:border-red-500', 'focus:ring-red-100');
        phoneInput.classList.add('border-slate-300', 'focus:border-slate-500', 'focus:ring-slate-200');
        phoneInput.removeAttribute('aria-invalid');
        phoneInput.removeAttribute('aria-describedby');
        phoneError.textContent = '';
        phoneError.classList.add('hidden');
    };

    const showError = (message) => {
        phoneInput.classList.remove('border-slate-300', 'focus:border-slate-500', 'focus:ring-slate-200');
        phoneInput.classList.add('border-red-500', 'focus:border-red-500', 'focus:ring-red-100');
        phoneInput.setAttribute('aria-invalid', 'true');
        phoneInput.setAttribute('aria-describedby', 'phone-number-error');
        phoneError.textContent = message;
        phoneError.classList.remove('hidden');
    };

    const initialError = phoneError.textContent.trim();

    if (initialError) {
        showError(initialError);
    }

    phoneInput.addEventListener('input', () => {
        let digits = phoneInput.value.replace(/[^0-9]/g, '');

        // Nomor lokal dimasukkan setelah kode negara, jadi angka 0 tidak boleh berada di depan.
        digits = digits.replace(/^0+/, '');

        phoneInput.value = digits;

        if (phoneInput.value === '') {
            clearError();
        } else if (iti.isValidNumber()) {
            clearError();
        } else {
            showError('Nomor telepon belum lengkap atau formatnya salah untuk negara yang dipilih.');
        }
    });

    const preventLeadingZero = (event) => {
        if (event.data !== '0') {
            return;
        }

        const start = phoneInput.selectionStart ?? 0;
        const end = phoneInput.selectionEnd ?? start;
        const nextValue = phoneInput.value.slice(0, start) + phoneInput.value.slice(end);

        if (nextValue.length === 0 || start === 0) {
            event.preventDefault();
        }
    };

    phoneInput.addEventListener('beforeinput', preventLeadingZero);
    phoneInput.addEventListener('keydown', (event) => {
        if (event.key !== '0') {
            return;
        }

        const start = phoneInput.selectionStart ?? 0;
        const end = phoneInput.selectionEnd ?? start;
        if (start === 0 && end === phoneInput.value.length) {
            event.preventDefault();
        } else if (start === 0 && end === 0) {
            event.preventDefault();
        }
    });

    phoneInput.addEventListener('countrychange', clearError);
    phoneInput.addEventListener('paste', (event) => {
        event.preventDefault();
        const pastedDigits = (event.clipboardData?.getData('text') ?? '').replace(/[^0-9]/g, '');
        const digits = pastedDigits.replace(/^0+/, '');
        const start = phoneInput.selectionStart ?? phoneInput.value.length;
        const end = phoneInput.selectionEnd ?? start;
        phoneInput.setRangeText(digits, start, end, 'end');
        phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
    });
    phoneInput.addEventListener('countrychange', () => {
        phoneInput.value = phoneInput.value.replace(/^0+/, '');
    });
    phoneForm.addEventListener('submit', (event) => {
        if (!iti.isValidNumber()) {
            event.preventDefault();
            showError('Masukkan nomor telepon yang valid untuk negara yang dipilih.');
            phoneInput.focus();
            return;
        }

        phoneInput.value = iti.getNumber();
    });
}

const list = document.getElementById('messages');

if (window.chatConversation && list) {
    const form = list.parentElement.querySelector('form[action]');
    let lastSequence = [...list.querySelectorAll('[data-sequence]')].reduce((latest, item) => Math.max(latest, Number(item.dataset.sequence)), 0);
    const seenMessageIds = new Set([...list.querySelectorAll('[data-message-id]')].map((item) => item.dataset.messageId));

    const appendMessage = (message) => {
        if (seenMessageIds.has(message.id)) return;
        seenMessageIds.add(message.id);
        const item = document.createElement('li');
        item.dataset.messageId = message.id;
        if (message.sequence) {
            item.dataset.sequence = message.sequence;
            lastSequence = Math.max(lastSequence, Number(message.sequence));
        }
        const isBot = message.sender_type === 'bot';
        item.className = `w-fit max-w-[85%] whitespace-pre-wrap break-words rounded-xl px-4 py-3 text-sm ${message.sender_type === 'guest' ? 'self-end bg-amber-100' : (isBot ? 'self-start bg-slate-100 text-slate-800' : 'self-start bg-slate-100')}`;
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
    };

    let syncPromise;
    const syncGuestConversation = async () => {
        if (syncPromise) return syncPromise;
        const params = new URLSearchParams({ conversation: window.chatConversation, after: String(lastSequence) });
        syncPromise = (async () => {
            const response = await fetch(`/chat/sync?${params}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Gagal menyinkronkan chat.');
            const data = await response.json();
            data.messages.forEach(appendMessage);
        })();
        try {
            await syncPromise;
        } finally {
            syncPromise = null;
        }
    };

    const conversationChannel = window.Echo.channel(`conversation.${window.chatConversation}`);
    conversationChannel.listen('.UserBlocked', () => {
        form?.replaceWith(Object.assign(document.createElement('div'), {
            className: 'border-t border-slate-200 bg-slate-50 px-5 py-4',
            innerHTML: '<p class="text-sm font-medium text-slate-800">Chat ini tidak dapat digunakan.</p><p class="mt-1 text-sm text-slate-600">Nomor telepon Anda sedang dibatasi, jadi pesan tidak dapat dikirim.</p>',
        }));
    });

    conversationChannel.listen('.MessageSent', appendMessage);
    window.addEventListener('realtime:connected', () => { syncGuestConversation().catch(console.error); });
    window.addEventListener('online', () => { syncGuestConversation().catch(console.error); });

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
