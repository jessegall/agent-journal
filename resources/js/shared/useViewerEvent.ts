import { onBeforeUnmount, onMounted } from "vue";
import { journalEcho } from "@shared/echo";
import { signedInActorId } from "@shared/signedInActor";

/**
 * Calls the listener with what an event carries each time the server sends it to the signed-in viewer, for as long as the
 * component shows; a guest receives nothing.
 */
export function useViewerEvent<Payload>(event: string, listener: (payload: Payload) => void): void {
    const actorId = signedInActorId();

    if (actorId === null) return;

    const channel = `journal.user.${actorId}`;

    onMounted(() => journalEcho().private(channel).listen(event, listener));
    onBeforeUnmount(() => journalEcho().private(channel).stopListening(event, listener));
}
