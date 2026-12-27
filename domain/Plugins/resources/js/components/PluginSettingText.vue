<script setup lang="ts">
import { computed } from "vue";
import Input from "@components/form/Input.vue";
import type { PluginSettingData } from "@generated/types/plugins";
import { useTypedText } from "@shared/useTypedText";

/**
 * A text or number of a plugin's settings. What is written is given a moment after the typing stops, or when the field
 * is left; a number that is none stays in the field, marked, and is not given.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    field: PluginSettingData;
    disabled: boolean;
}>();

const emit = defineEmits<{
    change: [value: string | number];
}>();

const WHOLE_NUMBER = /^-?\d+$/;

// ----------[ Composables ]----------

const { typed, give, giveSoon } = useTypedText(() => String(props.field.value), change);

// ----------[ Computed ]----------

const isNumber = computed(() => props.field.type === "number");
const isInvalid = computed(() => isNumber.value && !WHOLE_NUMBER.test(typed.value.trim()));

// ----------[ Methods ]----------

function change(text: string): void {
    if (!isInvalid.value) emit("change", isNumber.value ? Number(text) : text);
}
</script>

<template>
    <Input
        v-model="typed"
        :class="isNumber ? 'w-21 text-right tabular-nums' : 'w-37.5 @min-[700px]:w-45'"
        :inputmode="isNumber ? 'numeric' : undefined"
        :aria-label="field.key"
        :invalid="isInvalid"
        :disabled="disabled"
        @input="giveSoon"
        @blur="give"
    />
</template>
