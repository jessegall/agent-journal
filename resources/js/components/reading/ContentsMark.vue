<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ReadingMark } from "@/generated/types/core";

/**
 * At the end of a page in the contents: a dot for one that is new to the reader, a pencil for one that is being written.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: Exclude<ReadingMark, "planned">;
}>();

// ----------[ Computed ]----------

const label = computed(() => translate(`core.frontend.reading.mark.${props.mark}`));
</script>

<template>
    <span
        class="grid size-3 flex-none place-items-center text-status-working"
        role="img"
        :aria-label="label"
        :title="label"
    >
        <template v-if="mark === 'writing'"><Icon name="pencil" :size="12" /></template>
        <template v-else><span class="size-1.5 rounded-full bg-current" /></template>
    </span>
</template>
