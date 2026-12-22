<script setup lang="ts">
import { computed } from "vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import Toggle from "@components/form/Toggle.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { PluginSettingData } from "@generated/types/plugins";
import { useProjectSave } from "../composables/projectSaves";
import PluginPaths from "./PluginPaths.vue";
import PluginSettingText from "./PluginSettingText.vue";

/**
 * One setting of a plugin under the name its release gave it, changed in place with what fits its type.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    field: PluginSettingData;
    disabled: boolean;
}>();

// ----------[ Composables ]----------

const saveChange = useProjectSave();

// ----------[ Computed ]----------

const choices = computed(() => props.field.choices.map((choice) => ({ value: choice, label: choice })));
const paths = computed(() => (Array.isArray(props.field.value) ? props.field.value : []));

// ----------[ Methods ]----------

function save(value: PluginSettingData["value"]): void {
    saveChange({ settings: { [props.field.key]: value } });
}
</script>

<template>
    <div
        class="flex min-h-11.5 items-center gap-3 py-1.5"
        :class="{ 'flex-wrap': field.type === 'paths' }"
        :data-plugin-setting="field.key"
    >
        <span class="min-w-0 flex-1 text-field wrap-anywhere text-text">{{ field.key }}</span>
        <SwitchCase :value="field.type">
            <template #flag>
                <Toggle
                    :label="field.key"
                    :model-value="field.value === true"
                    :disabled="disabled"
                    @update:model-value="save"
                />
            </template>
            <template #choice>
                <template v-if="disabled">
                    <span class="text-field text-text-3">{{ field.value }}</span>
                </template>
                <template v-else>
                    <QuietSelect
                        :label="field.key"
                        :options="choices"
                        :model-value="String(field.value)"
                        @update:model-value="save"
                    />
                </template>
            </template>
            <template #paths>
                <div class="flex w-full flex-col">
                    <PluginPaths :paths="paths" :disabled="disabled" @change="save" />
                </div>
            </template>
            <template #default>
                <PluginSettingText :field="field" :disabled="disabled" @change="save" />
            </template>
        </SwitchCase>
    </div>
</template>
