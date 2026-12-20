<script setup lang="ts">
import { computed } from "vue";
import OptionCards from "@components/form/OptionCards.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The driver of a new account, each with who signs you in.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
}>();

const emit = defineEmits<{
    confirm: [];
}>();

const provider = defineModel<string | null>("provider", { required: true });

// ----------[ Computed ]----------

const cards = computed(() =>
    props.dialog.providers.map((choice) => ({ value: choice.value, title: choice.mark.label, line: choice.company })),
);

// ----------[ Methods ]----------

function markOf(value: string) {
    return props.dialog.providers.find((choice) => choice.value === value)?.mark ?? null;
}
</script>

<template>
    <OptionCards v-model="provider" :label="dialog.providerLabel" :options="cards" @confirm="emit('confirm')">
        <template #icon="{ value }"><DriverIcon :mark="markOf(value)" :size="18" /></template>
    </OptionCards>
</template>
