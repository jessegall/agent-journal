<script setup lang="ts">
import type { ImageCommandData } from "@/generated/types/toolkits";

/**
 * Command names after each other as they are typed: one that was left out is struck through, and one another toolkit gives
 * too stands out.
 */

// ----------[ Setup ]----------

defineProps<{
    commands: readonly ImageCommandData[];
}>();
</script>

<template>
    <p class="mt-px flex flex-wrap gap-x-2.5 font-mono text-small text-text-2" data-command-names>
        <template v-for="command in commands" :key="command.name">
            <span :class="{ 'text-tone-warn line-through': command.isLeftOut, 'text-danger': command.isClashing }">
                {{ command.name }}
            </span>
        </template>
    </p>
</template>
