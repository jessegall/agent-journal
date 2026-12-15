<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Dialog from "@components/dialog/Dialog.vue";
import GhostButton from "@components/button/GhostButton.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import type { AddProjectDialogData } from "@generated/types/projects";

/**
 * Adding a project in a dialog: the question where it is, and a card for each way to connect one.
 */

// ----------[ Setup ]----------

defineProps<{
    addProject: AddProjectDialogData;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Methods ]----------

function choose(option: AddProjectDialogData["options"][number]): void {
    if (option.href === null) return;

    router.visit(option.href);
}
</script>

<template>
    <Dialog :open="true" :title="addProject.title" data-add-project-dialog @close="emit('close')">
        <template #description>{{ addProject.line }}</template>
        <div class="px-4 py-4">
            <SetupOptions :options="addProject.options" :label="addProject.line" @choose="choose" />
        </div>
        <template #footer>
            <GhostButton @click="emit('close')">{{ addProject.cancelLabel }}</GhostButton>
        </template>
    </Dialog>
</template>
