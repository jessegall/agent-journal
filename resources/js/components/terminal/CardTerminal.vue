<script setup lang="ts">
import TerminalScreen from "@components/terminal/TerminalScreen.vue";

/** A terminal excerpt inside a card. */

// ----------[ Setup ]----------

defineProps<{
    content: unknown;
    label: string;
    startsAtTop?: boolean;
}>();
</script>

<template>
    <TerminalScreen
        class="max-h-[190px] border-t border-line focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        :content="content"
        :starts-at-top="startsAtTop"
        tabindex="0"
        role="region"
        :aria-label="label"
    >
        <slot />
    </TerminalScreen>
</template>
