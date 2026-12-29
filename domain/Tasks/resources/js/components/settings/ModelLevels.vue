<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import type { ModelLevelsData } from "@generated/types/tasks";
import { translate } from "@shared/translate";
import ModelLevelRow from "./ModelLevelRow.vue";

/**
 * The level of each model a task may go to, grouped under the mark of its driver.
 */

// ----------[ Setup ]----------

defineProps<{
    settingsBlock: ModelLevelsData;
}>();
</script>

<template>
    <section :aria-label="translate('tasks.frontend.model_levels.title')" class="pt-5.5" data-model-levels>
        <header class="border-b border-border px-settings pb-1.5">
            <h3 class="text-body font-semibold text-text">{{ translate("tasks.frontend.model_levels.title") }}</h3>
            <p class="text-small text-text-3">{{ translate("tasks.frontend.model_levels.hint") }}</p>
        </header>
        <template v-for="driver in settingsBlock.drivers" :key="driver.driver">
            <div class="flex items-center gap-2 px-settings pt-3 pb-1">
                <DriverIcon :mark="driver.mark" />
                <b class="text-field font-medium text-text">{{ driver.driver }}</b>
            </div>
            <template v-for="level in driver.levels" :key="level.from.key">
                <ModelLevelRow :level="level" :words="settingsBlock.words" />
            </template>
        </template>
    </section>
</template>
