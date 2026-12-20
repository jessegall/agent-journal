<script setup lang="ts">
import ActionRow from "@components/layout/ActionBar.vue";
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

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <CommandOutput class="text-text-2" :text="card.output" :empty-text="card.emptyText" />
    <template v-if="card.stop">
        <ActionRow><PageActionButton :action="card.stop" data-command-stop /></ActionRow>
    </template>
</template>
