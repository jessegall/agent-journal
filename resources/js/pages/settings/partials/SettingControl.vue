<script setup lang="ts">
import { computed } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import ChipInput from "@components/form/ChipInput.vue";
import Select from "@components/form/Select.vue";
import Toggle from "@components/form/Toggle.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { SettingData } from "@/generated/types/core";
import SettingStatus from "./SettingStatus.vue";
import SettingValueForm from "./SettingValueForm.vue";
import { useSettingList, useSettingSave } from "./settingList";

/**
 * One setting as a row: its name and line on the left, its control on the right, and just left of the control one place
 * for the save under way, that it is saved, or the reset of a changed setting, which shows while the row is hovered or
 * holds the keyboard focus. A refused value shows its line under the control.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
    marked?: string;
}>();

// ----------[ Composables ]----------

const settings = useSettingList();
const { status, error, save, resetToDefault, clearError } = useSettingSave(() => props.setting);

// ----------[ Computed ]----------

const isRefused = computed(() => error.value !== null);
const items = computed(() => (Array.isArray(props.setting.value) ? props.setting.value.map(String) : []));

const control = computed(() => {
    const { type } = props.setting;

    return type === "number" || type === "text" ? "field" : type;
});

// ----------[ Methods ]----------

function flip(isOn: boolean): void {
    save(isOn ? "1" : "0");
}

function choose(value: string | null): void {
    if (value) save(value);
}

function addItem(text: string): void {
    save([...items.value, text].join(", "));
}

function removeItem(position: number): void {
    save(items.value.filter((_, index) => index !== position).join(", "));
}
</script>

<template>
    <SettingItem
        :title="setting.label"
        :hint="setting.description"
        :change-label="setting.isChanged ? settings.changed : undefined"
        :marked="marked"
        start
        :data-setting="setting.key"
    >
        <div class="flex flex-col items-end gap-1.5">
            <div class="flex min-h-7.5 items-center gap-2">
                <SettingStatus
                    :status="status"
                    :is-changed="setting.isChanged"
                    :reset-label="setting.resetLabel"
                    @reset="resetToDefault"
                />
                <SwitchCase :value="control">
                    <template #switch>
                        <Toggle
                            :label="setting.label"
                            :model-value="setting.value === true"
                            @update:model-value="flip"
                        />
                    </template>
                    <template #list>
                        <ChipInput
                            :items="items"
                            :label="setting.label"
                            :unit="setting.unit ?? undefined"
                            :invalid="isRefused"
                            @add="addItem"
                            @remove="removeItem"
                            @type="clearError"
                        />
                    </template>
                    <template #choice>
                        <Select
                            narrow
                            :aria-label="setting.label"
                            :options="setting.choices"
                            :model-value="String(setting.value)"
                            :invalid="isRefused"
                            @update:model-value="choose"
                        />
                    </template>
                    <template #field>
                        <SettingValueForm
                            :setting="setting"
                            :invalid="isRefused"
                            @save="save"
                            @reset="resetToDefault"
                            @restore="clearError"
                        />
                    </template>
                </SwitchCase>
            </div>
            <template v-if="error">
                <p role="alert" class="max-w-70 text-right text-badge text-danger" data-setting-error>{{ error }}</p>
            </template>
        </div>
    </SettingItem>
</template>
