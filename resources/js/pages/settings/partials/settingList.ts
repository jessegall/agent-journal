import { useForm } from "@inertiajs/vue3";
import { inject, onBeforeUnmount, provide, ref, type InjectionKey, type Ref } from "vue";
import { reset, update } from "@/routes/settings";
import type { SettingData } from "@/generated/types/core";

/** What the settings page gives every setting row: the hidden words of its marks and the props a save reads again. */
export type SettingList = {
    changed: string;
    saving: string;
    saved: string;
    reloadedProps: () => string[];
};

/** Where a setting's save is: under way, just done, or neither. */
export type SaveStatus = "idle" | "saving" | "saved";

const settingListKey: InjectionKey<SettingList> = Symbol("settingList");

const SAVED_SHOWN_FOR = 1500;

/** A setting was drawn outside the settings page, which gives the words of its marks. */
export class SettingListMissing extends Error {
    constructor() {
        super("A setting stands outside the settings page.");
    }
}

/** Offers the setting rows inside the words of their marks and the props a save reads again. */
export function provideSettingList(settings: SettingList): void {
    provide(settingListKey, settings);
}

/** The words of a setting row's marks and the props a save reads again, as the settings page offers them. */
export function useSettingList(): SettingList {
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
    const status = ref<SaveStatus>("idle");
    const error = ref<string | null>(null);
    let timer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => clearTimeout(timer));

    function send(url: string, data: Record<string, string>): void {
        clearTimeout(timer);
        status.value = "saving";
        error.value = null;

        useForm(data).post(url, {
            only: settings.reloadedProps(),
            preserveScroll: true,
            preserveState: true,
            onSuccess: showSaved,
            onError: (errors) => showRefusal(errors.value ?? null),
        });
    }

    function showSaved(): void {
        status.value = "saved";
        timer = setTimeout(() => (status.value = "idle"), SAVED_SHOWN_FOR);
    }

    function showRefusal(refusal: string | null): void {
        status.value = "idle";
        error.value = refusal;
    }

    return {
        status,
        error,
        save: (value) => send(update.url(setting().key), { value }),
        resetToDefault: () => send(reset.url(setting().key), {}),
        clearError: () => (error.value = null),
    };
}
