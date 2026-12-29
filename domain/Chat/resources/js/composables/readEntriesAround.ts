import { router } from "@inertiajs/vue3";

/** Reads the entries around one anew, so a card that stands far up shows how its record is now. */
export function readEntriesAround(name: string, position: string): void {
    router.reload({
        only: [name],
        data: { entries: `around:${position}` },
        preserveUrl: true,
        preserveErrors: true,
    });
}
