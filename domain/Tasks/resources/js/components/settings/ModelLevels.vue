<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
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

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SettingsSection
        :title="translate('tasks.frontend.model_levels.title')"
        :line="translate('tasks.frontend.model_levels.hint')"
        data-model-levels
    >
        <template v-for="driver in settingsBlock.drivers" :key="driver.driver">
            <SettingsSection :title="driver.driver">
                <template #lead><DriverIcon :mark="driver.mark" /></template>
                <template v-for="level in driver.levels" :key="level.from.key">
                    <ModelLevelRow :level="level" :words="settingsBlock.words" />
                </template>
            </SettingsSection>
        </template>
    </SettingsSection>
</template>
