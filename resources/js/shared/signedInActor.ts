import { usePage } from "@inertiajs/vue3";

/**
 * The id of the actor signed in on this page; null for a guest.
 */
export function signedInActorId(): string | null {
    const viewer = usePage().props.viewer;

    return viewer.type === "guest" ? null : viewer.id;
}
