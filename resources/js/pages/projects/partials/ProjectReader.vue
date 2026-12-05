<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import FormErrors from "@components/form/FormErrors.vue";
import ListPager from "@components/list/ListPager.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { ProjectExportListItemData, ProjectPageTargetData } from "@shared/CoreTypes";
import FolderActions from "./FolderActions.vue";
import LinkedFolderCard from "./LinkedFolderCard.vue";
import { sendPageAction } from "@shared/pageActions";
import { remove } from "@generated/routes/connections/projects";
import { remove as removeWorktree } from "@generated/routes/connections/worktrees";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import ProjectWorkspacePicker from "./ProjectWorkspacePicker.vue";
import HintText from "@components/Text/HintText.vue";

/**
 * One project read beside the list: its folder's state and action, the agents working in it and the other agents, each
 * page on its own; on a project whose folder is verified the owner sets each agent's access there.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: ProjectPageTargetData; exportItems: ProjectExportListItemData[] }>();
// The connected folder of the project, read from the page's folders.
const folder = computed(() => props.exportItems.find((item) => item.projectId === props.target.project.id) ?? null);
// A refused change, such as agents still working in the project, comes back as the page's errors.
const page = usePage<{ errors: Record<string, string> }>();
const project = computed(() => props.target.project);
const assigned = computed(() => props.target.assigned);
const others = computed(() => props.target.others);
const worktrees = computed(() => props.target.worktrees);

function removeTree(tree: string): void {
    sendPageAction(removeWorktree(tree), {}, { only: ["target"] });
}

function removeProject(): void {
    sendPageAction(remove(project.value.id), {}, { only: ["projects", "layout", "target", "exportItems", "machineFolders"] });
}
</script>

<template>
    <article class="space-y-4 p-4" data-project-reader>
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-title font-semibold">{{ project.label }}</h2>
            <template v-if="target.isDisconnectable">
                <span data-remove-project>
                    <ConfirmAction
                        label="Disconnect project"
                        :question="`Disconnect ${project.label}? Its folder and history stay; its agents work in scratch.`"
                        confirm-label="Disconnect"
                        @confirm="removeProject"
                    />
                </span>
            </template>
        </div>
        <template v-if="folder">
            <FolderActions :folder="folder" />
        </template>
        <template v-if="target.linkedFolder">
            <LinkedFolderCard :folder="target.linkedFolder" />
        </template>
        <FormErrors :errors="page.props.errors" />
        <template v-if="target.hasReadyFolder">
            <p class="text-small text-text-3" data-worktree-availability>
                {{
                    target.allowsWorktrees
                        ? "Git worktrees: each agent may have its own."
                        : `Git worktrees: not offered. ${target.worktreeDiagnostic ?? "The folder is not checked yet."}`
                }}
            </p>
        </template>
        <TitledSection title="Agents in this project" :level="3" compact>
            <template v-if="assigned.agents.length === 0">
                <HintText>No agent works in this project.</HintText>
            </template>
            <SettingGroup label="Agents in this project">
                <template v-for="agent in assigned.agents" :key="agent.id">
                    <ProjectWorkspacePicker
                        :agent="agent"
                        :project-id="project.id"
                        :project-label="project.label"
                        :is-ready="target.hasReadyFolder"
                        :is-writable="target.isWritable"
                        :allows-worktrees="target.allowsWorktrees"
                    />
                </template>
            </SettingGroup>
            <ListPager :page="assigned.page" :last-page="assigned.lastPage" parameter="assignedPage" />
        </TitledSection>
        <template v-if="target.hasReadyFolder">
            <TitledSection title="Other agents" :level="3" compact data-project-others>
                <template v-if="others.agents.length === 0">
                    <HintText>Every agent works in this project.</HintText>
                </template>
                <SettingGroup label="Other agents">
                    <template v-for="agent in others.agents" :key="agent.id">
                        <ProjectWorkspacePicker :agent="agent" :project-id="project.id" :project-label="project.label" :is-writable="target.isWritable"
                            :allows-worktrees="target.allowsWorktrees"
                            :is-ready="target.hasReadyFolder"
                        />
                    </template>
                </SettingGroup>
                <ListPager :page="others.page" :last-page="others.lastPage" parameter="otherPage" />
            </TitledSection>
        </template>
        <template v-if="worktrees.worktrees.length > 0">
            <TitledSection title="Agents' worktrees" :level="3" compact data-project-worktrees>
                <SettingGroup label="Agents' worktrees">
                    <template v-for="tree in worktrees.worktrees" :key="tree.id">
                        <SettingItem
                            :title="`${tree.agentName}: ${tree.branch}`"
                            :hint="tree.diagnostic ?? `${tree.path}, from ${tree.baseCommit?.slice(0, 7) ?? 'its first commit'}`"
                            data-project-worktree
                        >
                            <template v-if="tree.status === 'removed'">
                                <small class="text-badge text-text-3">Removed, branch kept</small>
                            </template>
                            <template v-else>
                                <ConfirmAction
                                    label="Remove"
                                    :question="`Remove the checkout of ${tree.branch}? Its branch stays.`"
                                    confirm-label="Remove"
                                    @confirm="removeTree(tree.id)"
                                />
                            </template>
                        </SettingItem>
                    </template>
                </SettingGroup>
                <ListPager :page="worktrees.page" :last-page="worktrees.lastPage" parameter="worktreePage" />
            </TitledSection>
        </template>
    </article>
</template>
