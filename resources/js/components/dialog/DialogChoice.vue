<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import { useDialog } from "@shared/useDialog";
import type { DialogChoiceData } from "@generated/types/core";

/**
 * A title with a card for each way on, and a button that closes the dialog.
 */

// ----------[ Setup ]----------

defineProps<{
    choice: DialogChoiceData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { close } = useDialog();
</script>

<template>
    <SetupStepBody data-dialog-choice :layout="choice.layout">
        <template #actions>
            <GhostButton @click="close">{{ choice.closeLabel }}</GhostButton>
        </template>
    </SetupStepBody>
</template>
