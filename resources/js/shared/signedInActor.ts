import { usePage } from "@inertiajs/vue3";

/**
 * The id of the actor signed in on this page.
 */
export function signedInActorId(): string {
    return usePage().props.viewer.id;
}
