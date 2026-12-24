import { router } from "@inertiajs/vue3";
import { ref, type Ref } from "vue";

/**
 * Sends a request without values that leaves the page where it is, and says whether one is on its way.
 */
export function useQuietPost(): { isSending: Ref<boolean>; send: (href: string) => void } {
    const isSending = ref(false);

    function send(href: string): void {
        isSending.value = true;

        router.post(
            href,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => (isSending.value = false),
            },
        );
    }

    return { isSending, send };
}
