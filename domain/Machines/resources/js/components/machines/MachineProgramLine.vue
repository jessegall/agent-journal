<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { MachineLinesData } from "@generated/types/machines";

/** Shows the state of a machine program request and its retry action. */

// ----------[ Setup ]----------

defineProps<{
    program: NonNullable<MachineLinesData["program"]>;
}>();
</script>

<template>
    <template v-if="program.retry">
        <div class="flex flex-wrap items-center gap-2">
            <p class="text-tone-warn">{{ program.text }}</p>
            <PageActionButton :action="program.retry" />
        </div>
    </template>
    <template v-else>
        <p class="text-text-3">{{ program.text }}</p>
        <TerminalCommand pending />
    </template>
</template>
