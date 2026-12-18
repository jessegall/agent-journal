<script setup lang="ts">
import { computed } from "vue";
import CommandChips from "@components/display/CommandChips.vue";
import type { ImageCommandData } from "@/generated/types/toolkits";

/**
 * The commands of a toolkit as chips: one that was left out is struck through, and one another toolkit gives too stands
 * out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    commands: readonly ImageCommandData[];
}>();

// ----------[ Computed ]----------

const names = computed(() => props.commands.map((command) => command.name));
const leftOut = computed(() => props.commands.filter((command) => command.isLeftOut).map((command) => command.name));
const clashing = computed(() => props.commands.filter((command) => command.isClashing).map((command) => command.name));
</script>

<template>
    <CommandChips class="mt-1.5" :commands="names" :left-out="leftOut" :clashing="clashing" data-command-names />
</template>
