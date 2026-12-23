import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    channelAuthorization: {
        endpoint: '/broadcasting/auth',
        transport: 'ajax',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' },
    },
});

const pusherConnection = window.Echo.connector.pusher.connection;
let connectionIndicator;
let reconnectSyncTimer;

const updateConnectionIndicator = (state) => {
    if (!connectionIndicator) {
        connectionIndicator = document.createElement('p');
        connectionIndicator.id = 'realtime-connection-status';
        connectionIndicator.setAttribute('role', 'status');
        connectionIndicator.className = 'fixed bottom-4 right-4 z-50 rounded-lg border px-3 py-2 text-xs font-medium shadow-sm';
        document.body.append(connectionIndicator);
    }

    if (state === 'connected') {
        connectionIndicator.textContent = 'Realtime tersambung';
        connectionIndicator.className = 'fixed bottom-4 right-4 z-50 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800 shadow-sm';
        window.dispatchEvent(new Event('realtime:connected'));
        window.clearTimeout(reconnectSyncTimer);
        reconnectSyncTimer = window.setTimeout(() => connectionIndicator?.remove(), 2500);
        return;
    }

    connectionIndicator.textContent = state === 'connecting' || state === 'initialized'
        ? 'Menghubungkan realtime…'
        : 'Realtime terputus. Mencoba menyambung ulang…';
    connectionIndicator.className = 'fixed bottom-4 right-4 z-50 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900 shadow-sm';
};

pusherConnection.bind('state_change', ({ current }) => updateConnectionIndicator(current));
updateConnectionIndicator(pusherConnection.state);
