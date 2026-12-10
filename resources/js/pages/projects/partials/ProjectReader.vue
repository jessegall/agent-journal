<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import FormErrors from "@components/form/FormErrors.vue";
import ListPager from "@components/list/ListPager.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { ProjectAgentList, ProjectExportListItemData, ProjectHeaderData, ProjectWorktreeList } from "@shared/CoreTypes";
import { PROJECT_READER_PROPS } from "@shared/projectReaderProps";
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
const props = defineProps<{
    project: ProjectHeaderData;
    projectFolder: ProjectExportListItemData | null;
    assignedAgents: ProjectAgentList;
    otherAgents: ProjectAgentList;
    worktrees: ProjectWorktreeList;
}>();
// A refused change, such as agents still working in the project, comes back as the page's errors.
const page = usePage<{ errors: Record<string, string> }>();
const shown = computed(() => props.project.project);

function removeTree(tree: string): void {
    sendPageAction(removeWorktree({ project: shown.value.id, tree }), {}, { only: ["worktrees"] });
}

function removeProject(): void {
    sendPageAction(
        remove(shown.value.id),
        {},
        { only: ["projects", "results", "selectedKey", "exportItems", "machineFolders", ...PROJECT_READER_PROPS] },
    );
}
</script>

<template>
    <article class="space-y-4 p-4" data-project-reader>
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-title font-semibold">{{ shown.label }}</h2>
            <template v-if="project.isDisconnectable">
                <span data-remove-project>
                    <ConfirmAction
                        label="Disconnect project"
                        :question="`Disconnect ${shown.label}? Its folder and history stay; its agents work in scratch.`"
                        confirm-label="Disconnect"
                        @confirm="removeProject"
                    />
                </span>
            </template>
        </div>
        <template v-if="projectFolder">
            <FolderActions :folder="projectFolder" />
        </template>
        <template v-if="project.linkedFolder">
            <LinkedFolderCard :folder="project.linkedFolder" />
        </template>
        <FormErrors :errors="page.props.errors" />
        <template v-if="project.hasReadyFolder">
            <p class="text-small text-text-3" data-worktree-availability>
                {{
                    project.allowsWorktrees
                        ? "Git worktrees: each agent may have its own."
                        : `Git worktrees: not offered. ${project.worktreeDiagnostic ?? "The folder is not checked yet."}`
                }}
            </p>
        </template>
        <TitledSection title="Agents in this project" :level="3" compact>
            <template v-if="assignedAgents.agents.length === 0">
                <HintText>No agent works in this project.</HintText>
            </template>
            <SettingGroup label="Agents in this project">
                <template v-for="agent in assignedAgents.agents" :key="agent.id">
                    <ProjectWorkspacePicker
                        :agent="agent"
                        :project-id="shown.id"
                        :project-label="shown.label"
                        :is-ready="project.hasReadyFolder"
                        :is-writable="project.isWritable"
                        :allows-worktrees="project.allowsWorktrees"
                    />
                </template>
            </SettingGroup>
            <ListPager v-bind="assignedAgents.pager" :only="['assignedAgents']" />
        </TitledSection>
        <template v-if="project.hasReadyFolder">
            <TitledSection title="Other agents" :level="3" compact data-project-others>
                <template v-if="otherAgents.agents.length === 0">
                    <HintText>Every agent works in this project.</HintText>
                </template>
                <SettingGroup label="Other agents">
                    <template v-for="agent in otherAgents.agents" :key="agent.id">
                        <ProjectWorkspacePicker :agent="agent" :project-id="shown.id" :project-label="shown.label" :is-writable="project.isWritable"
                            :allows-worktrees="project.allowsWorktrees"
                            :is-ready="project.hasReadyFolder"
                        />
                    </template>
                </SettingGroup>
                <ListPager v-bind="otherAgents.pager" :only="['otherAgents']" />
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
                <ListPager v-bind="worktrees.pager" :only="['worktrees']" />
            </TitledSection>
        </template>
    </article>
</template>
