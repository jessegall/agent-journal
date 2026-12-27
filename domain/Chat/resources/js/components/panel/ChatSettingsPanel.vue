<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import SwitchMark from "@components/form/SwitchMark.vue";
import { translate } from "@shared/translate";
import type { ChatSettingsData } from "@generated/types/chat";

/**
 * The settings of a chat, each a switch under what it is about. Whoever only reads along sees how they stand.
 */

// ----------[ Types ]----------

type Setting = "letsReadOutside" | "notifiesWhenBehind";

// ----------[ Setup ]----------

const props = defineProps<{
    settings?: ChatSettingsData;
}>();

defineOptions({
    inheritAttrs: false,
});

const GROUPS: { heading: string; setting: Setting; label: string }[] = [
    {
        heading: translate("chat.frontend.panel.settings.started_agents"),
        setting: "letsReadOutside",
        label: translate("chat.frontend.panel.settings.read_outside"),
    },
    {
        heading: translate("chat.frontend.panel.settings.branch"),
        setting: "notifiesWhenBehind",
        label: translate("chat.frontend.panel.settings.notifies_when_behind"),
    },
];

// ----------[ State ]----------

const change = useForm({});

// ----------[ Methods ]----------

function flip(setting: Setting): void {
    const settings = props.settings;

    if (settings === undefined || !settings.isEditable || change.processing) return;

    change.transform(() => ({ [setting]: !settings[setting] }));
    change.post(settings.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <template v-if="settings">
        <div class="py-1.5" data-chat-settings>
            <template v-for="group in GROUPS" :key="group.setting">
                <h3 class="px-4 pt-1.5 pb-1 text-small text-text-3">{{ group.heading }}</h3>
                <BaseButton
                    class="flex min-h-10 w-full items-center gap-3 px-4 text-left text-field outline-none hover:bg-hover focus-visible:bg-hover pointer-coarse:min-h-14"
                    role="switch"
                    :aria-checked="settings[group.setting]"
                    :disabled="!settings.isEditable || change.processing"
                    :data-chat-setting="group.setting"
                    @click="flip(group.setting)"
                >
                    <span class="min-w-0 flex-1 truncate">{{ group.label }}</span>
                    <SwitchMark :checked="settings[group.setting]" />
                </BaseButton>
            </template>
        </div>
    </template>
</template>
