<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SettingItem from "@components/display/SettingItem.vue";
import Toggle from "@components/form/Toggle.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { reset, update } from "@/routes/settings";
import type { SettingData } from "@/generated/types/core";
import SettingValueForm from "./SettingValueForm.vue";
import { useSettingLabels } from "./settingLabels";

/**
 * One setting with its name, a line on what it does and its default: a switch saves as it is flipped, a number or text
 * saves with its button, and a changed one says so and can go back to its default.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
}>();

// ----------[ Composables ]----------

const labels = useSettingLabels();

// ----------[ Methods ]----------

function flip(isOn: boolean): void {
    router.post(update.url(props.setting.key), { value: isOn ? "1" : "0" }, { preserveScroll: true });
}

function resetToDefault(): void {
    router.post(reset.url(props.setting.key), {}, { preserveScroll: true });
}
</script>

<template>
    <SettingItem
        :title="setting.label"
        :hint="setting.description"
        :change-label="setting.isChanged ? labels.changed : undefined"
        start
        :data-setting="setting.key"
    >
        <div class="flex flex-col items-end gap-1">
            <template v-if="setting.type === 'switch'">
                <Toggle :label="setting.label" :model-value="setting.value === true" @update:model-value="flip" />
            </template>
            <template v-else>
                <SettingValueForm :setting="setting" />
            </template>
            <p class="text-small text-text-3" data-setting-default>{{ labels.default }} {{ setting.defaultText }}</p>
            <template v-if="setting.isChanged">
                <GhostButton size="small" data-setting-reset @click="resetToDefault">{{ labels.reset }}</GhostButton>
            </template>
        </div>
    </SettingItem>
</template>
