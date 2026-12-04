<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SettingRow from "@components/display/SettingRow.vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import AddProjectDialog from "@components/projects/AddProjectDialog.vue";
import HintText from "@components/Text/HintText.vue";
import type { FolderSearchData } from "@generated/types/connections";
import type { NewChatPage } from "@generated/types/chat";
import { router, usePage } from "@inertiajs/vue3";
import { useAppContext } from "@shared/appContext";
import type { ProjectsPage } from "@shared/CoreTypes";
import { computed, nextTick, ref, shallowRef, useTemplateRef } from "vue";
import type { useProjectChoices } from "../../../composables/useProjectChoices";
import ProjectChoices from "./ProjectChoices.vue";

const props = defineProps<{
    projects: NewChatPage["projectChoices"];
    choices: ReturnType<typeof useProjectChoices>;
    disabled: boolean;
}>();

const page = usePage<Partial<Pick<ProjectsPage, "exports" | "exportAttempt" | "isLocalInstallation" | "githubAccount">> & {
    folderSearch?: FolderSearchData | null;
}>();
const { viewer } = useAppContext();
const mayCreate = computed(() => viewer.value.type === "owner");
const anchor = shallowRef<HTMLElement | null>(null);
const dialog = useTemplateRef("projectDialog");
const isOpen = ref(false);
const isLoading = ref(false);
const loadFailed = ref(false);
const labels = computed(() => {
    const chosen = new Set(props.choices.chosen.value.map((choice) => choice.projectId));

    return props.projects.filter((project) => chosen.has(project.id)).map((project) => project.label);
});
const label = computed(() => {
    if (labels.value.length === 0) return "Choose projects";
    if (labels.value.length === 1) return labels.value[0];

    return `${labels.value.length} selected`;
});

function toggle(event: MouseEvent): void {
    anchor.value = event.currentTarget as HTMLElement;
    isOpen.value = !isOpen.value;
}

function refuseOpen(): false {
    loadFailed.value = true;

    return false;
}

function openDialog(): void {
    isOpen.value = false;
    loadFailed.value = false;
    anchor.value?.focus();

    if (dialog.value !== null) {
        dialog.value.open();

        return;
    }

    isLoading.value = true;
    router.reload({
        only: ["exports", "exportAttempt", "isLocalInstallation", "githubAccount", "folderSearch"],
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
    <SettingRow compact width="medium" title="Project" class="py-2.5" data-new-chat-row="project">
        <template v-if="projects.length">
            <Button
                variant="bordered"
                :aria-expanded="isOpen"
                aria-haspopup="dialog"
                :aria-label="`Project, ${label}`"
                :disabled="disabled"
                data-open-project-picker
                @click="toggle"
            >
                {{ label }}
                <Icon name="chevron" :size="12" class="rotate-90" />
            </Button>
            <Popover v-model:open="isOpen" label="Project picker" :anchor="anchor" :width="320">
                <div class="flex max-h-80 flex-col gap-2 overflow-auto p-3">
                    <ProjectChoices :projects="projects" :choices="choices" :disabled="disabled" />
                    <Button v-if="mayCreate" class="self-start" :disabled="disabled" data-create-project @click="openDialog">
                        Create project
                    </Button>
                </div>
            </Popover>
        </template>
        <Button
            v-else-if="mayCreate"
            variant="bordered"
            :disabled="disabled"
            :pending="isLoading"
            data-create-project
            @click="openDialog"
        >
            Create project
        </Button>
        <HintText v-else>Works in scratch.</HintText>
        <HintText v-if="loadFailed" role="status">Could not open Add project. Try again.</HintText>
    </SettingRow>
    <AddProjectDialog
        v-if="mayCreate && page.props.exports && page.props.githubAccount"
        ref="projectDialog"
        :exports="page.props.exports"
        :attempt="page.props.exportAttempt ?? null"
        :is-local-installation="page.props.isLocalInstallation ?? false"
        :github-account="page.props.githubAccount"
        :search="page.props.folderSearch"
        :refresh-props="['projectChoices']"
    />
</template>
