<script setup lang="ts">
import { computed } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SettingStatus from "@/pages/settings/partials/SettingStatus.vue";
import { useSettingList, useSettingSave } from "@/pages/settings/partials/settingList";
import type { SettingData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * One model's level: its name with the word for the level, the five levels to press, and the reset of a changed one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
    words: string[];
}>();

// ----------[ Composables ]----------

const settings = useSettingList();
const { status, error, save, resetToDefault } = useSettingSave(() => props.setting);

// ----------[ Computed ]----------

const items = computed(() =>
    props.words.map((word, index) => ({
        value: String(index + 1),
        label: String(index + 1),
        hint: `${index + 1} · ${word}`,
    })),
);

const word = computed(() => props.words[Number(props.setting.value) - 1]);

const level = computed({
    get: () => String(props.setting.value),
    set: (value: string) => save(value),
});
</script>

<template>
    <SettingItem
        :title="setting.label"
        :hint="word"
        :change-label="setting.isChanged ? settings.changed : undefined"
        :data-setting="setting.key"
    >
        <div class="flex flex-col items-end gap-1.5">
            <div class="flex items-center gap-2">
                <SettingStatus :status="status" :setting="setting" @reset="resetToDefault" />
                <SegmentedControl
                    v-model="level"
                    :items="items"
                    :label="translate('tasks.frontend.model_levels.level_of', { model: setting.label })"
                />
            </div>
            <template v-if="error">
                <p role="alert" class="text-badge text-danger">{{ error }}</p>
            </template>
        </div>
    </SettingItem>
</template>
