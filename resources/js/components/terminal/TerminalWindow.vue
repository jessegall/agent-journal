<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A small dark terminal window: a header with the terminal mark, its title and the actions in its slot, and the body
 * below it.
 *
 * @look bg-term
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();
</script>

<template>
    <div class="flex min-h-0 flex-col overflow-hidden rounded-card bg-term" data-terminal-window>
        <div class="flex flex-none items-center justify-between gap-2 border-b border-white/15 py-1 pr-1.5 pl-3">
            <span class="flex min-w-0 items-center gap-2 truncate text-small text-term-text">
                <Icon name="term" :size="16" class="flex-none text-term-dim" />
                {{ title }}
            </span>
            <span class="flex flex-none items-center gap-1 text-term-text">
                <slot name="actions" />
            </span>
        </div>
        <slot />
    </div>
</template>
