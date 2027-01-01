<script setup lang="ts">
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";

/** The first and last day of a period of the viewer's own, side by side. */

// ----------[ Setup ]----------

defineProps<{
    start: string;
    end: string;
}>();

const emit = defineEmits<{
    start: [day: string];
    end: [day: string];
}>();
</script>

<template>
    <div class="grid grid-cols-2 gap-2 px-3.5 pt-0.5 pb-3.5">
        <label class="flex flex-col gap-1 text-small text-text-3">
            {{ translate("core.frontend.spotlight.start") }}
            <Input type="date" :model-value="start" data-range-start @update:model-value="emit('start', $event)" />
        </label>
        <label class="flex flex-col gap-1 text-small text-text-3">
            {{ translate("core.frontend.spotlight.end") }}
            <Input type="date" :model-value="end" data-range-end @update:model-value="emit('end', $event)" />
        </label>
    </div>
</template>
