<script setup lang="ts">
import CommandChip from "@components/display/CommandChip.vue";

/**
 * Commands after each other as chips, wrapping onto the next line when they do not fit.
 */

// ----------[ Setup ]----------

defineProps<{
    commands: readonly string[];
}>();
</script>

<template>
    <span class="flex flex-wrap gap-1" data-command-chips>
        <template v-for="command in commands" :key="command">
            <CommandChip :name="command" />
        </template>
    </span>
</template>
