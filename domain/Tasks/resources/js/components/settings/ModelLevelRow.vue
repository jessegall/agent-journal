<script setup lang="ts">
import { computed } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import { useSettingList } from "@/pages/settings/partials/settingList";
import type { ModelLevelData } from "@generated/types/tasks";
import { translate } from "@shared/translate";
import ModelLevelChoice from "./ModelLevelChoice.vue";

/**
 * One model's levels: its name with the simplest and hardest task in words, and the two rows of levels.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    level: ModelLevelData;
    words: string[];
}>();

// ----------[ Composables ]----------

const settings = useSettingList();

// ----------[ Computed ]----------

const range = computed(() =>
    translate("tasks.frontend.model_levels.range", {
        from: props.words[Number(props.level.from.value) - 1] ?? "",
        upTo: props.words[Number(props.level.upTo.value) - 1] ?? "",
    }),
);

const isChanged = computed(() => props.level.from.isChanged || props.level.upTo.isChanged);
</script>

<template>
    <SettingItem :title="level.from.label" :hint="range" :change-label="isChanged ? settings.changed : undefined">
        <div class="flex flex-col items-end gap-1.5">
            <ModelLevelChoice
                :setting="level.from"
                :words="words"
                :word="translate('tasks.frontend.model_levels.from')"
            />
            <ModelLevelChoice
                :setting="level.upTo"
                :words="words"
                :word="translate('tasks.frontend.model_levels.up_to')"
            />
        </div>
    </SettingItem>
</template>
