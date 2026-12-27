import { router } from "@inertiajs/vue3";
import { ref, watch, type Ref } from "vue";

/**
 * Asks the page for the project of the agent chosen to write a new book, and says for which agent the answer is there.
 * A newer choice cancels the question of the one before it.
 */
export function useWriterProject(writer: () => string, isAgent: () => boolean): { answeredFor: Ref<string | null> } {
    const answeredFor = ref<string | null>(null);
    let cancelRead: (() => void) | null = null;

    watch(writer, (chosen) => {
        cancelRead?.();
        answeredFor.value = null;
        if (!isAgent()) return;

        router.reload({
            data: { writer: chosen },
            only: ["writerProject"],
            preserveUrl: true,
            preserveErrors: true,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onSuccess: () => (answeredFor.value = chosen),
        });
    });

    return { answeredFor };
}
