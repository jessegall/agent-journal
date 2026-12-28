import { usePoll, router } from '@inertiajs/vue3';

function read() { return router.reload(); }

window.setInterval(read, 1000);
setInterval(() => Date.now(), 1000);

function readAgain() {
    void load(notes, {});
    setTimeout(readAgain, 1000);
}

function searchAfterTyping() {
    setTimeout(() => load(search, {}), 250);
}

usePoll(1000, { only: ["notes"] });
usePoll(1000, { only: ["services"] });
usePoll(1000, { only: ["services", "serviceLog"] });
usePoll(1000, { only: ["services", "notes"] });
