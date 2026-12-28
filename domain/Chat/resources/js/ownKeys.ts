import { usePage } from "@inertiajs/vue3";
import { PRIVATE } from "@shared/privateStorage";

/** The key of something the signed-in user wrote, such as in a chat, which nobody else who signs in here finds. */
export function ownKey(name: string, chat = ""): string {
    const viewerId = usePage().props?.viewer?.id;

    return PRIVATE + [name, viewerId, chat].filter(Boolean).join(":");
}

/** The key under which an earlier version kept it, before it told the users of one browser apart. */
export function sharedKey(name: string, chat: string): string {
    return PRIVATE + [name, chat].join(":");
}
