import { onBeforeUnmount, onMounted } from "vue";
import { journalEcho } from "@shared/echo";
import { signedInActorId } from "@shared/signedInActor";

/**
 * Calls the listener with what an event carries each time the server sends it to the signed-in viewer, for as long as the
 * component shows.
 */
export function useViewerEvent<Payload>(event: string, listener: (payload: Payload) => void): void {
    const channel = `journal.user.${signedInActorId()}`;

    onMounted(() => journalEcho().private(channel).listen(event, listener));
    onBeforeUnmount(() => journalEcho().private(channel).stopListening(event, listener));
}
