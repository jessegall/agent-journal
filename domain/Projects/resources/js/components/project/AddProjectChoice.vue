<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import { dialogPageClose } from "@shared/dialogPage";
import type { AddProjectDialogData } from "@generated/types/projects";

/**
 * Where the new project is: a card for each way to connect one, and Cancel.
 */

// ----------[ Setup ]----------

defineProps<{
    addProject: AddProjectDialogData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const closeDialog = dialogPageClose();

// ----------[ Methods ]----------

function choose(option: AddProjectDialogData["options"][number]): void {
    if (option.href === null) return;

    router.visit(option.href);
}
</script>

<template>
    <div class="flex flex-col gap-4 p-4" data-add-project-dialog>
        <p class="m-0 text-small text-text-2">{{ addProject.line }}</p>
        <SetupOptions :options="addProject.options" :label="addProject.line" @choose="choose" />
        <div class="flex justify-end">
            <GhostButton @click="closeDialog?.()">{{ addProject.cancelLabel }}</GhostButton>
        </div>
    </div>
</template>
