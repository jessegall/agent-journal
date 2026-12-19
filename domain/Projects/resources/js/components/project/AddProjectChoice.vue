<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupOptions from "@components/layout/SetupOptions.vue";
import ProjectDialogContent from "./ProjectDialogContent.vue";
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

// ----------[ Methods ]----------

function choose(option: AddProjectDialogData["options"][number]): void {
    if (option.href === null) return;

    router.visit(option.href);
}
</script>

<template>
    <ProjectDialogContent :line="addProject.line" :close-label="addProject.cancelLabel" data-add-project-dialog>
        <SetupOptions class="px-4" :options="addProject.options" :label="addProject.line" @choose="choose" />
    </ProjectDialogContent>
</template>
