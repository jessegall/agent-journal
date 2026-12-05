<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Select from "@components/form/Select.vue";
import AddProjectDialog from "@components/projects/AddProjectDialog.vue";
import HintText from "@components/Text/HintText.vue";
import type { NewChatPage } from "@generated/types/chat";
import { router, usePage } from "@inertiajs/vue3";
import { useAppContext } from "@shared/appContext";
import type { FolderSearchData, ProjectsPageLayout } from "@shared/CoreTypes";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import type { useProjectChoices } from "../../../composables/useProjectChoices";

const props = defineProps<{
    projects: NewChatPage["projectChoices"];
    choices: ReturnType<typeof useProjectChoices>;
    disabled: boolean;
}>();

const page = usePage<
    Partial<Pick<ProjectsPageLayout, "exportItems" | "exportAttempt" | "githubAccount">> & {
        folderSearch?: FolderSearchData | null;
    }
>();
const { viewer } = useAppContext();
const canCreate = computed(() => viewer.value.type === "owner");
const dialog = useTemplateRef("projectDialog");
const isLoading = ref(false);
const loadFailed = ref(false);
const projectOptions = computed(() =>
    props.projects.map((project) => ({ value: project.id, label: project.label, item: project.item })),
);
const linkedFolderId = ref<string | null>(null);
/** The one project the agent starts in; more can be assigned once it runs. */
const chosenProject = computed<string | null>({
    get: () => props.choices.chosen.value[0]?.projectId ?? null,
    set: (projectId) => props.choices.choose(projectId),
});

watch([() => props.projects, () => page.props.exportItems, linkedFolderId], ([projects, exports, folderId]) => {
    if (folderId === null) return;

    const exportItem = exports?.find((item) => item.id === folderId);
    const projectId = exportItem?.projectId ?? folderId;

    if (projects.some((project) => project.id === projectId)) {
        chosenProject.value = projectId;
        linkedFolderId.value = null;
    }
});

function refuseOpen(): false {
    loadFailed.value = true;

    return false;
}

function openDialog(): void {
    loadFailed.value = false;

    if (dialog.value !== null) {
        dialog.value.open();

        return;
    }

    isLoading.value = true;
    router.reload({
        only: ["exportItems", "exportAttempt", "githubAccount", "folderSearch"],
        preserveErrors: true,
        onSuccess: async () => {
            await nextTick();
            if (dialog.value === null) {
                loadFailed.value = true;

                return;
            }

            dialog.value.open();
        },
        onError: refuseOpen,
        onNetworkError: refuseOpen,
        onHttpException: refuseOpen,
        onFinish: () => {
            isLoading.value = false;
        },
    });
}
</script>

<template>
    <SettingItem compact width="medium" title="Project" v-slot="{ titleId }" class="py-2.5" data-new-chat-row="project">
        <template v-if="projects.length">
            <Select
                v-model="chosenProject"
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
                :pending="isLoading"
                data-create-project
                @click="openDialog"
            >
                Create project
            </Button>
        </template>
        <template v-if="loadFailed">
            <HintText role="status">Could not open Add project. Try again.</HintText>
        </template>
    </SettingItem>
    <template v-if="canCreate && page.props.exportItems && page.props.githubAccount">
        <AddProjectDialog
            ref="projectDialog"
            :exports="page.props.exportItems"
            :attempt="page.props.exportAttempt ?? null"
            :github-account="page.props.githubAccount"
            :search="page.props.folderSearch"
            :refresh-props="['projectChoices']"
            open-label="Use this project"
            @linked="linkedFolderId = $event"
        />
    </template>
</template>
