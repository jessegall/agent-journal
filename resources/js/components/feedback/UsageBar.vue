<script setup lang="ts">
import { computed } from "vue";

/**
 * A thin bar of how much of something is used, with its label beside it, such as the free room of a disk.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    fraction: number;
    label: string;
}>();

// ----------[ Computed ]----------

const percent = computed(() => Math.round(Math.min(Math.max(props.fraction, 0), 1) * 100));
</script>

<template>
    <div class="flex items-center gap-2.5" data-usage-bar>
        <div class="h-1.25 flex-1 rounded-full bg-border-2" role="img" :aria-label="`${percent}%`">
            <div class="h-full rounded-full bg-text-3" :style="{ width: `${percent}%` }" />
        </div>
        <span class="flex-none text-small text-text-3">{{ label }}</span>
    </div>
</template>
