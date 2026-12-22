import { router } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";
import { inject, onBeforeUnmount, provide, ref, type InjectionKey, type Ref } from "vue";

/** Where a save is: under way, just done, or neither. */
export type SaveStatus = "idle" | "saving" | "saved";

/** What a profile's page gives each part that saves: where a change goes, and how the latest save of the page went. */
type ProfileSaves = {
    href: () => string;
    latest: Ref<SaveStatus>;
};

const profileSavesKey: InjectionKey<ProfileSaves> = Symbol("profileSaves");

export const SAVED_SHOWN_FOR = 1500;

/** How long a text waits after the last key before it saves. */
export const TYPING_PAUSE = 600;

const RELOADED_PROPS = ["profile", "reader"];

/** A part that saves stands outside a profile's page. */
export class ProfileSavesMissing extends Error {
    constructor() {
        super("A part that saves a profile stands outside the profile's page.");
    }
}

/** Offers the parts of a profile's page where their changes go; gives back how the latest save went, for the bar. */
export function provideProfileSaves(href: () => string): Ref<SaveStatus> {
    const latest = ref<SaveStatus>("idle");

    provide(profileSavesKey, { href, latest });

    return latest;
}

/**
 * Saves a change of one part of a profile at once: its status shows the save under way and, for a moment, that it is
 * done, and so does the page's; a refused change comes back as the error.
 */
export function useProfileSave(): {
    status: Ref<SaveStatus>;
    error: Ref<string | null>;
    save: (change: RequestPayload) => void;
} {
    const saves = inject(profileSavesKey);

    if (saves === undefined) throw new ProfileSavesMissing();

    const { href, latest } = saves;
    const status = ref<SaveStatus>("idle");
    const error = ref<string | null>(null);
    let timer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => clearTimeout(timer));

    function show(next: SaveStatus): void {
        status.value = next;
        latest.value = next;
    }

    function showSaved(): void {
        show("saved");
        timer = setTimeout(() => show("idle"), SAVED_SHOWN_FOR);
    }

    function showRefusal(errors: Record<string, string>): void {
        show("idle");
        error.value = Object.values(errors)[0] ?? null;
    }

    function save(change: RequestPayload): void {
        clearTimeout(timer);
        show("saving");
        error.value = null;

        router.post(href(), change, {
            only: RELOADED_PROPS,
            preserveScroll: true,
            preserveState: true,
            onSuccess: showSaved,
            onError: showRefusal,
        });
    }

    return { status, error, save };
}
