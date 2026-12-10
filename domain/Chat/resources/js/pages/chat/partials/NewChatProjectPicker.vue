<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Select from "@components/form/Select.vue";
import AddProjectDialog from "@components/projects/AddProjectDialog.vue";
import type { NewChatPage } from "@generated/types/chat";
import { usePage } from "@inertiajs/vue3";
import { useAppContext } from "@shared/appContext";
import type { ProjectsPageLayout } from "@shared/CoreTypes";
import { computed, ref, useTemplateRef, watch } from "vue";
import type { useProjectChoices } from "../../../composables/useProjectChoices";

const props = defineProps<{
    projects: NewChatPage["projectChoices"];
    choices: ReturnType<typeof useProjectChoices>;
    disabled: boolean;
}>();

const page = usePage<
    Partial<Pick<ProjectsPageLayout, "exportItems" | "exportAttempt" | "exportAvailability" | "githubAccount">>
>();
const { viewer } = useAppContext();
const canCreate = computed(() => viewer.value.type === "owner");
const dialog = useTemplateRef("projectDialog");
const projectOptions = computed(() =>
    props.projects.map((project) => ({ value: project.id, label: project.label, item: project.item })),
);
const linkedFolderId = ref<string | null>(null);
/** The one project the agent starts in; more can be assigned once it runs. */
const selectedProject = computed<string | null>({
    get: () => props.choices.chosen.value[0]?.projectId ?? null,
    set: (projectId) => props.choices.choose(projectId),
});

watch([() => props.projects, () => page.props.exportItems, linkedFolderId], ([projects, exports, folderId]) => {
    if (folderId === null) return;

    const exportItem = exports?.find((item) => item.id === folderId);
    const projectId = exportItem?.projectId ?? folderId;

    if (projects.some((project) => project.id === projectId)) {
        selectedProject.value = projectId;
        linkedFolderId.value = null;
    }
});

/** Opening draws the dialog's shell alone; it reads the folders, the account or the import when its way is entered. */
function openDialog(): void {
    dialog.value?.open();
}
</script>

<template>
    <SettingItem compact width="medium" title="Project" v-slot="{ titleId }" class="py-2.5" data-new-chat-row="project">
        <template v-if="projects.length">
            <Select
                v-model="selectedProject"
                :options="projectOptions"
                placeholder="No project"
                :disabled="disabled"
                :aria-labelledby="titleId"
                data-new-chat-project
            />
        </template>
        <template v-else-if="canCreate">
            <Button
                variant="bordered"
                :disabled="disabled"
                data-create-project
                @click="openDialog"
            >
                Create project
            </Button>
        </template>
    </SettingItem>
    <template v-if="canCreate">
        <AddProjectDialog
            ref="projectDialog"
            :exports="page.props.exportItems"
            :attempt="page.props.exportAttempt ?? null"
            :availability="page.props.exportAvailability"
            :github-account="page.props.githubAccount"
            :refresh-props="['projectChoices']"
            open-label="Use this project"
            @linked="linkedFolderId = $event"
        />
    </template>
</template>
