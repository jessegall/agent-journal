<script setup lang="ts">
import { useTemplateRef } from "vue";
import { useFollowBottom } from "@shared/useFollowBottom";

/**
 * A terminal's screen, dark in both colour schemes: what its slot holds in the terminal's type, kept at the newest line
 * as more arrives, or at its first when it is all there already, with a waiting prompt below it when asked for.
 *
 * @look bg-term
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: unknown;
    hasPrompt?: boolean;
    startsAtTop?: boolean;
}>();

// ----------[ State ]----------

const screen = useTemplateRef<HTMLElement>("screen");

// ----------[ Lifecycle ]----------

if (!props.startsAtTop) useFollowBottom(screen, () => props.content);
</script>

<template>
    <div
        ref="screen"
        class="h-full min-h-0 overflow-y-auto bg-term font-mono text-[12px] leading-[1.65] text-term-text"
        data-terminal-screen
    >
        <slot />
        <template v-if="hasPrompt">
            <p class="flex items-center gap-2 px-3 pb-2" data-terminal-prompt>
                <span class="text-term-dim select-none">$</span>
                <span class="terminal-cursor h-[1.1em] w-[0.55em] bg-term-text" aria-hidden="true" />
            </p>
        </template>
    </div>
</template>

<style scoped>
.terminal-cursor {
    animation: terminal-cursor 1.1s steps(1) infinite;
}

@keyframes terminal-cursor {
    50% {
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .terminal-cursor {
        animation: none;
    }
}
</style>
