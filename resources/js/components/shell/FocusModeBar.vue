<script setup lang="ts">
import { useFocusMode } from "@shared/focusMode";

/**
 * A bar that slides away in focus mode and comes back while the pointer is at the top of the window.
 */

// ----------[ Composables ]----------

const { areBarsHidden } = useFocusMode();
</script>

<template>
    <div
        class="grid shrink-0 transition-[grid-template-rows] duration-200 ease-out"
        :class="areBarsHidden ? 'grid-rows-[0fr]' : 'grid-rows-[1fr]'"
        :data-focus-hidden="areBarsHidden || undefined"
        data-focus-mode-bar
    >
        <div class="min-h-0 overflow-hidden" :inert="areBarsHidden"><slot /></div>
    </div>
</template>
