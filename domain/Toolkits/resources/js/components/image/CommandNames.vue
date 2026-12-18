<script setup lang="ts">
import CommandChip from "@components/display/CommandChip.vue";
import type { ImageCommandData } from "@/generated/types/toolkits";

/**
 * The commands of a toolkit as chips: one that was left out is struck through, and one another toolkit gives too stands
 * out.
 */

// ----------[ Setup ]----------

defineProps<{
    commands: readonly ImageCommandData[];
}>();
</script>

<template>
    <p class="mt-1.5 flex flex-wrap gap-1" data-command-names>
        <template v-for="command in commands" :key="command.name">
            <CommandChip :name="command.name" :is-left-out="command.isLeftOut" :is-clashing="command.isClashing" />
        </template>
    </p>
</template>
