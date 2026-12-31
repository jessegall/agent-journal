<script setup lang="ts">
import TerminalCommand from "@components/display/TerminalCommand.vue";
import { translate } from "@shared/translate";

/**
 * One command to paste on a machine, and under it what to do when nothing answers.
 */

// ----------[ Setup ]----------

defineProps<{
    command: string;
    hasNoAnswerHint: boolean;
}>();
</script>

<template>
    <p class="text-text-3">{{ translate("machines.frontend.paste") }}</p>
    <TerminalCommand :command="command" is-one-line />
    <template v-if="hasNoAnswerHint">
        <p class="text-text-3">{{ translate("machines.frontend.no_answer") }}</p>
    </template>
</template>
