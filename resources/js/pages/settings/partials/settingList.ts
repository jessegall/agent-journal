import { inject, provide, ref, type InjectionKey, type Ref } from "vue";
import { createChangeQueue, useSaveStatus, type SavedChange, type SaveStatus } from "@shared/savedChange";
import { reset, update } from "@/routes/settings";
import type { SettingData } from "@/generated/types/core";

/** What the settings page gives every setting row: the hidden words of its marks and the props a save reads again. */
export type SettingList = {
    changed: string;
    saving: string;
    saved: string;
    reloadedProps: () => string[];
};

const settingListKey: InjectionKey<SettingList & { send: (change: SavedChange) => void }> = Symbol("settingList");

/** A setting was drawn outside the settings page, which gives the words of its marks. */
export class SettingListMissing extends Error {
    constructor() {
        super("A setting stands outside the settings page.");
    }
}

/** Offers the setting rows inside the words of their marks and one line for their saves. */
export function provideSettingList(settings: SettingList): void {
    provide(settingListKey, { ...settings, send: createChangeQueue() });
}

/** The words of a setting row's marks and the line for its saves, as the settings page offers them. */
export function useSettingList(): SettingList & { send: (change: SavedChange) => void } {
    const settings = inject(settingListKey);

    if (settings === undefined) throw new SettingListMissing();

    return settings;
}

/**
 * Saves a setting's value or puts it back to its default: the status shows the save under way and, for a moment, that
 * it is done; a refused value comes back as the error, and the value typed stays.
 */
export function useSettingSave(setting: () => SettingData): {
    status: Ref<SaveStatus>;
    error: Ref<string | null>;
    save: (value: string) => void;
    resetToDefault: () => void;
    clearError: () => void;
} {
    const settings = useSettingList();
    const { status, show } = useSaveStatus();
    const error = ref<string | null>(null);

    function send(href: string, data: Record<string, string>): void {
        error.value = null;

        settings.send({
            request: () => ({ href, data, only: settings.reloadedProps() }),
            show,
            take: () => true,
            refuse: (reason) => (error.value = reason),
        });
    }

    return {
        status,
        error,
        save: (value) => send(update.url(setting().key), { value }),
        resetToDefault: () => send(reset.url(setting().key), {}),
        clearError: () => (error.value = null),
    };
}
