<script setup lang="ts">
import { computed } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import type { AddProjectDialogData, AddProjectStepPageLayout } from "@generated/types/projects";
import { pageComponent } from "@layouts/pageComponents";

/**
 * A step of adding a project in the add project dialog: the step's own component, which the setup draws too, given the
 * values of the page it stands on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    addProject: AddProjectDialogData;
    stepComponent: NonNullable<AddProjectStepPageLayout["stepComponent"]>;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Computed ]----------

const step = computed(() => pageComponent(props.stepComponent));
</script>

<template>
    <Dialog :open="true" :title="addProject.title" data-add-project-step @close="emit('close')">
        <component :is="step" v-bind="$attrs" />
    </Dialog>
</template>
