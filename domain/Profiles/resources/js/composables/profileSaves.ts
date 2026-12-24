import type { RequestPayload } from "@inertiajs/core";
import { computed, inject, provide, ref, type ComputedRef, type InjectionKey, type Ref } from "vue";
import { createChangeQueue, useSaveStatus, type SaveStatus } from "@shared/savedChange";

/** Why changes were refused, each by the field it is about, such as access.folders. */
export type ProfileRefusals = Record<string, string>;

/**
 * What a page of a profile gives each part that changes it: what takes a change, and why the last ones were refused.
 */
type ProfileSaves = {
    take: (field: string, change: RequestPayload, show: (status: SaveStatus) => void, done: () => void) => void;
    refusals: () => ProfileRefusals;
};

const profileSavesKey: InjectionKey<ProfileSaves> = Symbol("profileSaves");

const RELOADED_PROPS = ["profile", "reader"];

/** A part that saves stands outside a profile's page. */
export class ProfileSavesMissing extends Error {
    constructor() {
        super("A part that saves a profile stands outside the profile's page.");
    }
}

/**
 * Has the parts of a profile's page save each change at once at the address, one after the other; gives back how the
 * latest save went, for the bar.
 */
export function provideProfileSaves(href: () => string): Ref<SaveStatus> {
    const { status: latest, show: showLatest } = useSaveStatus();
    const refusals = ref<ProfileRefusals>({});
    const send = createChangeQueue();

    function take(
        field: string,
        change: RequestPayload,
        show: (status: SaveStatus) => void,
        done: () => void,
    ): void {
        refusals.value = withoutField(refusals.value, field);

        send({
            request: () => ({ href: href(), data: change, only: RELOADED_PROPS }),
            show: (status) => {
                show(status);
                showLatest(status);
            },
            take: () => {
                done();

                return true;
            },
            refuse: (reason) => (refusals.value = { ...refusals.value, [field]: reason }),
        });
    }

    provide(profileSavesKey, { take, refusals: () => refusals.value });

    return latest;
}

/** Has the parts of a new profile's page change its draft, where nothing is saved until it is made. */
export function provideProfileDraft(
    change: (field: string, change: RequestPayload) => void,
    refusals: () => ProfileRefusals,
): void {
    const take: ProfileSaves["take"] = (field, changed, _show, done) => {
        change(field, changed);
        done();
    };

    provide(profileSavesKey, { take, refusals });
}

/** The refusals that are not about the field or a part of it. */
export function withoutField(refusals: ProfileRefusals, field: string): ProfileRefusals {
    return Object.fromEntries(Object.entries(refusals).filter(([key]) => !isWithinField(key, field)));
}

/** Why the field, or a part of it, was refused; null when it was not. */
export function refusalOf(refusals: ProfileRefusals, field: string): string | null {
    const key = Object.keys(refusals).find((candidate) => isWithinField(candidate, field));

    return key === undefined ? null : (refusals[key] ?? null);
}

function isWithinField(key: string, field: string): boolean {
    return key === field || key.startsWith(`${field}.`);
}

/**
 * Changes one field of a profile: its status shows a save under way and, for a moment, that it is done, and so does the
 * page's; a refusal of the field comes back as the error. What is done after it runs only once the change was taken.
 */
export function useProfileSave(field: string): {
    status: Ref<SaveStatus>;
    error: ComputedRef<string | null>;
    save: (change: RequestPayload, done?: () => void) => void;
} {
    const saves = inject(profileSavesKey);

    if (saves === undefined) throw new ProfileSavesMissing();

    const { take, refusals } = saves;
    const { status, show } = useSaveStatus();
    const error = computed(() => refusalOf(refusals(), field));

    function save(change: RequestPayload, done: () => void = () => undefined): void {
        take(field, change, show, done);
    }

    return { status, error, save };
}
