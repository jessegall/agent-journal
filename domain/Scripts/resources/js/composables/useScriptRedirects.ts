import { router } from "@inertiajs/vue3";
import { useViewerEvent } from "@shared/useViewerEvent";

/**
 * Moves the page the signed-in user has open to the address a script's REDIRECT sends to their own channel.
 */
export function useScriptRedirects(): void {
    useViewerEvent<{ address: string }>(".ScriptPageOpened", ({ address }) => router.visit(address));
}
