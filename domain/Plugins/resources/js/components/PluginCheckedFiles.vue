<script setup lang="ts">
import { computed, ref } from "vue";
import Toggle from "@components/form/Toggle.vue";
import { translate } from "@shared/translate";
import { useProjectSave } from "../composables/projectSaves";
import PluginPaths from "./PluginPaths.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The files the checks look at: all of them, or the patterns they are narrowed to.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    paths: readonly string[];
    disabled: boolean;
}>();

// ----------[ State ]----------

const isPicking = ref(false);

// ----------[ Composables ]----------

const save = useProjectSave();

// ----------[ Computed ]----------

const isAll = computed(() => props.paths.length === 0 && !isPicking.value);
const count = computed(() => (props.paths.length === 0 ? undefined : props.paths.length));

// ----------[ Methods ]----------

function flipAll(isOn: boolean): void {
    isPicking.value = !isOn;

    if (isOn && props.paths.length > 0) save({ paths: [] });
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_checked_files.title')" :count="count">
        <template #aside>
            <span class="flex items-center gap-2 text-small text-text-2">
                <span aria-hidden="true">{{ translate("plugins.frontend.plugin_checked_files.all") }}</span>
                <Toggle
                    :label="translate('plugins.frontend.plugin_checked_files.all_files')"
                    :model-value="isAll"
                    :disabled="disabled"
                    data-plugin-all-files
                    @update:model-value="flipAll"
                />
            </span>
        </template>
        <template v-if="!isAll">
            <PluginPaths :paths="paths" :disabled="disabled" keeps-last @change="save({ paths: $event })" />
        </template>
    </PluginSection>
</template>
