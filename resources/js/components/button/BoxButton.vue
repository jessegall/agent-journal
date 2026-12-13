<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * A choice drawn as a box on a chart or board: a keyword, its text cut off where there is no room, and a note at the
 * end. It takes its place and width from its style.
 */

// ----------[ Setup ]----------

defineProps<{
    keyword: string;
    text?: string;
    note?: string;
    round?: boolean;
    quiet?: boolean;
}>();
</script>

<template>
    <BaseButton
        class="flex h-8 cursor-pointer items-center border border-border-2 bg-bg px-2.5 text-left font-mono text-[11.5px] text-text transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
        :class="round ? 'rounded-full' : 'rounded-control'"
        :title="`${keyword} ${text ?? ''}`.trim()"
    >
        <span class="mr-1.5 font-semibold" :class="quiet ? 'text-text-3' : 'text-tone-work'">{{ keyword }}</span>
        <span class="min-w-0 truncate">{{ text }}</span>
        <template v-if="note">
            <span class="ml-auto flex-none pl-1.5 text-[10.5px] text-text-3">{{ note }}</span>
        </template>
    </BaseButton>
</template>
