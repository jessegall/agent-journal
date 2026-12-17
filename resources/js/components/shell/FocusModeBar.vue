<script setup lang="ts">
import { computed } from "vue";
import { useFocusMode } from "@shared/focusMode";

/**
 * A bar that slides away in focus mode, or while it is hidden, and comes back while the pointer is at the top of the
 * window in focus mode.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    hidden?: boolean;
}>();

// ----------[ Composables ]----------

const { areBarsHidden } = useFocusMode();

// ----------[ Computed ]----------

const isHidden = computed(() => props.hidden || areBarsHidden.value);
</script>

<template>
    <div
        class="grid shrink-0 transition-[grid-template-rows] duration-200 ease-out"
        :class="isHidden ? 'grid-rows-[0fr]' : 'grid-rows-[1fr]'"
        :data-focus-hidden="isHidden || undefined"
        data-focus-mode-bar
    >
        <div class="min-h-0 overflow-hidden" :inert="isHidden"><slot /></div>
    </div>
</template>
