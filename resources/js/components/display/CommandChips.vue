<script setup lang="ts">
import CommandChip from "@components/display/CommandChip.vue";

/**
 * Commands after each other as chips, wrapping onto the next line when they do not fit; those left out are struck
 * through and those another part gives too show red.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        commands: readonly string[];
        leftOut?: readonly string[];
        clashing?: readonly string[];
    }>(),
    {
        leftOut: () => [],
        clashing: () => [],
    },
);
</script>

<template>
    <span class="flex flex-wrap gap-1" data-command-chips>
        <template v-for="command in commands" :key="command">
            <CommandChip
                :name="command"
                :is-left-out="leftOut.includes(command)"
                :is-clashing="clashing.includes(command)"
            />
        </template>
    </span>
</template>
