<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CommandOutput from "../components/display/CommandOutput.vue";
import type { CommandCardData } from "@generated/types/chat";

/**
 * What stands under a command's title on its card: the end of what it printed, and Stop while it runs in the background.
 */

// ----------[ Setup ]----------

defineProps<{
    card: CommandCardData;
}>();
</script>

<template>
    <CommandOutput :text="card.output" :empty-text="card.emptyText" />
    <template v-if="card.stop">
        <div class="flex justify-end"><PageActionButton :action="card.stop" data-command-stop /></div>
    </template>
</template>
