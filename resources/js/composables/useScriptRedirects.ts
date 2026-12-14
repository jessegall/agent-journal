import { onBeforeUnmount, onMounted } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { journalEcho } from "@/echo";
import type { ViewerData } from "@/generated/types/all";

const SCRIPT_PAGE_OPENED = ".ScriptPageOpened";

/**
 * Moves the page the signed-in user has open to the address a script's REDIRECT sends to their own channel.
 */
export function useScriptRedirects(): void {
    const page = usePage<{ viewer: ViewerData }>();
    let channel = "";

    onMounted(() => {
        if (page.props.viewer.type === "guest") return;

        channel = `journal.user.${page.props.viewer.id}`;
        journalEcho()
            .private(channel)
            .listen(SCRIPT_PAGE_OPENED, (event: { address: string }) => router.visit(event.address));
    });

    onBeforeUnmount(() => {
        if (channel) journalEcho().private(channel).stopListening(SCRIPT_PAGE_OPENED);
    });
}
