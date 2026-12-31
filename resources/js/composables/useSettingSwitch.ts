import { computed } from "vue";
import { chosenAmong } from "@shared/askedActions";
import { useHostedActions } from "@shared/usePageActions";
import type { ReaderSettingData } from "@/generated/types/core";

/** Whether a setting drawn as a switch is on, and the turning of it; its first choice turns it on. */
export function useSettingSwitch(setting: () => ReaderSettingData) {
    const { choose } = useHostedActions();

    const isOn = computed(() => chosenAmong(setting().choices) === setting().choices[0]);

    function turn(): void {
        const next = setting().choices[isOn.value ? 1 : 0];

        if (next !== undefined) choose(next.action, undefined, setting().title);
    }

    return { isOn, turn };
}
