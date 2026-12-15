import { inject, provide, type InjectionKey } from "vue";

/** The words the settings page puts on every setting's buttons and notes. */
export type SettingLabels = {
    save: string;
    cancel: string;
    reset: string;
    changed: string;
    default: string;
};

const settingLabelsKey: InjectionKey<SettingLabels> = Symbol("settingLabels");

/** A setting was drawn outside the settings page, which gives the words of its buttons and notes. */
export class SettingLabelsMissing extends Error {
    constructor() {
        super("A setting stands outside the settings page.");
    }
}

/** Offers the settings inside the words of their buttons and notes. */
export function provideSettingLabels(labels: SettingLabels): void {
    provide(settingLabelsKey, labels);
}

/** The words of a setting's buttons and notes, as the settings page offers them. */
export function useSettingLabels(): SettingLabels {
    const labels = inject(settingLabelsKey);

    if (labels === undefined) throw new SettingLabelsMissing();

    return labels;
}
