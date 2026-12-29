<script setup lang="ts">
import { computed } from "vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SettingStatus from "@/pages/settings/partials/SettingStatus.vue";
import { useSettingSave } from "@/pages/settings/partials/settingList";
import type { SettingData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * One of a model's two levels: its word before it, the five levels to press, and the reset of a changed one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
    words: string[];
    word: string;
}>();

// ----------[ Composables ]----------

const { status, error, save, resetToDefault } = useSettingSave(() => props.setting);

// ----------[ Computed ]----------

const items = computed(() =>
    props.words.map((word, index) => ({
        value: String(index + 1),
        label: String(index + 1),
        hint: `${index + 1} · ${word}`,
    })),
);

const level = computed({
    get: () => String(props.setting.value),
    set: (value: string) => save(value),
});
</script>

<template>
    <div class="flex flex-col items-end gap-1.5" :data-setting="setting.key">
        <div class="flex items-center gap-2">
            <SettingStatus :status="status" :setting="setting" @reset="resetToDefault" />
            <span class="text-small text-text-3">{{ word }}</span>
            <SegmentedControl
                v-model="level"
                :items="items"
                :label="translate('tasks.frontend.model_levels.level_of', { model: setting.label, word })"
            />
        </div>
        <template v-if="error">
            <p role="alert" class="text-badge text-danger">{{ error }}</p>
        </template>
    </div>
</template>
