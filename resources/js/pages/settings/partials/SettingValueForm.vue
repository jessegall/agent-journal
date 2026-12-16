<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Input from "@components/form/Input.vue";
import UnitInput from "@components/form/UnitInput.vue";
import type { SettingData } from "@/generated/types/core";

/**
 * The field of a number or text setting, its unit in the addon and its default as the placeholder. Enter or leaving the
 * field saves what was typed, Escape puts the value back, and a field left empty goes back to the default.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
    invalid: boolean;
}>();

const emit = defineEmits<{
    save: [value: string];
    reset: [];
    restore: [];
}>();

// ----------[ State ]----------

const draft = ref(String(props.setting.value));
let isRestoring = false;

// ----------[ Computed ]----------

const placeholder = computed(() => String(props.setting.default));
const inputMode = computed(() => (props.setting.type === "number" ? "numeric" : "text"));

// ----------[ Watchers ]----------

watch(() => props.setting.value, showValue);

// ----------[ Methods ]----------

function showValue(): void {
    draft.value = String(props.setting.value);
}

function commit(): void {
    if (isRestoring) {
        isRestoring = false;

        return;
    }

    const text = draft.value.trim();

    if (text === "") {
        showValue();

        if (props.setting.isChanged) emit("reset");

        return;
    }

    if (text !== String(props.setting.value)) emit("save", text);
}

function press(event: KeyboardEvent): void {
    const input = event.target as HTMLInputElement;

    if (event.key === "Enter") {
        event.preventDefault();
        input.blur();
    }

    if (event.key === "Escape") {
        isRestoring = true;
        showValue();
        emit("restore");
        input.blur();
    }
}
</script>

<template>
    <div class="flex" data-setting-field>
        <template v-if="setting.unit">
            <UnitInput
                v-model="draft"
                :unit="setting.unit"
                :label="setting.label"
                :invalid="invalid"
                :wide="setting.type === 'text'"
                :placeholder="placeholder"
                :inputmode="inputMode"
                @keydown="press"
                @blur="commit"
            />
        </template>
        <template v-else>
            <Input
                v-model="draft"
                :aria-label="setting.label"
                :invalid="invalid"
                :placeholder="placeholder"
                :inputmode="inputMode"
                class="tabular-nums"
                :class="setting.type === 'text' ? 'w-60' : 'w-30'"
                @keydown="press"
                @blur="commit"
            />
        </template>
    </div>
</template>
