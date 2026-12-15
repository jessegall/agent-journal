import { onBeforeUnmount, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { journalEcho } from "@shared/echo";
import { signedInActorId } from "@shared/signedInActor";

const SCRIPT_PAGE_OPENED = ".ScriptPageOpened";

/**
 * Moves the page the signed-in user has open to the address a script's REDIRECT sends to their own channel.
 */
export function useScriptRedirects(): void {
    const actorId = signedInActorId();
    let channel = "";

    onMounted(() => {
        if (actorId === null) return;

        channel = `journal.user.${actorId}`;
        journalEcho()
            .private(channel)
            .listen(SCRIPT_PAGE_OPENED, (event: { address: string }) => router.visit(event.address));
    });

    onBeforeUnmount(() => {
        if (channel) journalEcho().private(channel).stopListening(SCRIPT_PAGE_OPENED);
    });
}
