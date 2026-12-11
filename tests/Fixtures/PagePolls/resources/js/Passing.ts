import { useHttp } from '@inertiajs/vue3';

const device = useHttp({});
function exchange() { void device.post('/device'); }
setTimeout(exchange, 1000);
setTimeout(() => emit('search', value), 250);
document.addEventListener('visibilitychange', () => device.post('/presence'));
