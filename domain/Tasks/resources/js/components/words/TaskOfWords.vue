<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import type { DialogReferenceData } from "@generated/types/core";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";

/**
 * Task beside the words someone chose, which opens a new task with the words quoted in its brief and, under them, the
 * record they come from.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: DialogReferenceData;
    words: string;
    record: string;
    isIcon?: boolean;
}>();

const emit = defineEmits<{
    taken: [];
}>();

// ----------[ Composables ]----------

const { open } = useDialog();

// ----------[ Methods ]----------

function start(): void {
    const quoted = props.words.trim().replace(/^/gm, "> ");
    const brief = `${quoted}\n\n${translate("tasks.frontend.words.from", { record: props.record })}\n`;

    emit("taken");
    open(props.dialog, { props: () => ({ brief }) });
}
</script>

<template>
    <template v-if="isIcon">
        <IconButton
            icon="todos"
            size="lg"
            :label="translate('tasks.frontend.words.task')"
            data-task-of-words
            @mousedown.prevent
            @click="start"
        />
    </template>
    <template v-else>
        <ChosenWordsButton
            icon="todos"
            :label="translate('tasks.frontend.words.task')"
            data-task-of-words
            @choose="start"
        />
    </template>
</template>
