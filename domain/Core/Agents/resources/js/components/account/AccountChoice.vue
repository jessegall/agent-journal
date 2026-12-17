<script setup lang="ts">
import { onlyWayOf } from "./signInWays";
import { computed } from "vue";
import OptionCards from "@components/form/OptionCards.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The provider of a new account and the way to sign in to it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
}>();

const emit = defineEmits<{
    confirm: [];
}>();

const provider = defineModel<string>("provider", { required: true });
const method = defineModel<string | null>("method", { required: true });

// ----------[ Computed ]----------

const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));

const providerItems = computed(() =>
    props.dialog.providers.map((choice) => ({ value: choice.value, label: choice.mark.label })),
);

const methodCards = computed(() =>
    (chosen.value?.signIns ?? []).map((choice) => ({
        value: choice.value,
        title: choice.title,
        aside: choice.aside,
        description: choice.line,
    })),
);

// ----------[ Methods ]----------

function markOf(value: string) {
    return props.dialog.providers.find((choice) => choice.value === value)?.mark ?? null;
}

function chooseProvider(value: string): void {
    provider.value = value;
    method.value = onlyWayOf(props.dialog, value);
}
</script>

<template>
    <SegmentedControl
        :label="dialog.providerLabel"
        :items="providerItems"
        :model-value="provider"
        @update:model-value="chooseProvider"
    >
        <template #icon="{ value }">
            <DriverIcon :mark="markOf(value)" :size="14" />
        </template>
    </SegmentedControl>
    <OptionCards v-model="method" :label="dialog.methodLabel" :options="methodCards" @confirm="emit('confirm')">
        <template #icon>
            <DriverIcon :mark="chosen?.mark ?? null" :size="18" />
        </template>
    </OptionCards>
    <template v-if="!method">
        <div class="flex-1" />
        <p class="text-meta leading-normal text-text-3">{{ dialog.chooseHint }}</p>
    </template>
</template>
