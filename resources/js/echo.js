import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

/**
 * Reverb's public address comes from the server (window.reverb, written by the
 * layout from APP_URL), so the built assets work on any domain.
 */
const reverb = window.reverb ?? {};

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: reverb.key,
    wsHost: reverb.host,
    wsPort: reverb.port,
    wssPort: reverb.port,
    forceTLS: reverb.scheme === 'https',
    enabledTransports: ['ws', 'wss'],
});

/**
 * Run the callback whenever the game on this channel (`game.{code}`) changes,
 * and every 30 seconds as a fallback in case the websocket drops.
 */
window.onGameUpdated = (channel, callback) => {
    window.Echo.channel(channel).listen('.game.updated', callback);
    setInterval(callback, 30000);
};
