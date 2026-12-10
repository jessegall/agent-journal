import { router } from '@inertiajs/vue3';

function readAgain() { router.reload(); }

window.addEventListener('focus', readAgain);
document.addEventListener('visibilitychange', () => {
    router.visit('/notes');
});
window.addEventListener('resize', () => router.reload());
echo.connector.pusher.connection.bind('state_change', () => router.reload());
