import { visitAutomatically } from "@shared/automaticRequests";
import { useViewerEvent } from "@shared/useViewerEvent";

/**
 * Moves the page the signed-in user has open to the address a script's REDIRECT sends to their own channel.
 */
export function useScriptRedirects(): void {
    useViewerEvent<{ address: string }>(".ScriptPageOpened", ({ address }) => visitAutomatically(address));
}
