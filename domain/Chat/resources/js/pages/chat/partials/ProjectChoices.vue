<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Chip from "@components/display/Chip.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import BoxedList from "@components/list/BoxedList.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import HintText from "@components/Text/HintText.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { NewChatPage } from "@generated/types/chat";
import type { WorkspaceMode } from "@shared/CoreTypes";
import { computed } from "vue";
import type { useProjectChoices } from "../../../composables/useProjectChoices";

const props = defineProps<{
    projects: NewChatPage["projectChoices"];
    choices: ReturnType<typeof useProjectChoices>;
    disabled: boolean;
}>();

type Access = WorkspaceMode | "off";

function modes(allowsWorktrees: boolean): readonly { value: Access; label: string; disabled?: boolean; hint?: string }[] {
    return [
        { value: "off", label: "Off" },
        { value: "direct", label: "Direct" },
        { value: "worktree", label: "Worktree", disabled: !allowsWorktrees,
            hint: allowsWorktrees ? undefined : "Worktrees unavailable" },
    ];
}

const items = computed(() => {
    const selected = props.choices.chosen.value;
    const main = props.choices.body.value.mainProjectId;
    return props.projects.map((project) => {
        const choice = selected.find((each) => each.projectId === project.id);
        const mode: Access = project.isReady && choice ? choice.mode : "off";
        return { project, mode, isMain: mode !== "off" && project.id === main };
    }).sort((first, second) =>
        Number(second.isMain) - Number(first.isMain) + Number(second.mode !== "off") - Number(first.mode !== "off"),
    );
});
</script>

<template>
    <div class="flex flex-col gap-2" data-project-choices>
        <BoxedList :items="items" :key-of="({ project }) => project.id" flush>
            <template #default="{ item }">
                <ListItem variant="two" static class="border-b-0" data-project-choice>
                    <template #lead><ListItemIcon name="folder" /></template>
                    <template #title>
                        <span class="flex items-center gap-2">
                            <span class="truncate">{{ item.project.label }}</span>
                            <Chip v-if="item.isMain" variant="faint">Main</Chip>
                            <Button v-else-if="item.mode !== 'off'" variant="ghost" size="sm"
                                :disabled="disabled" @click="choices.makeMain(item.project.id)">Make main</Button>
                            <StateBadge v-if="!item.project.isReady" label="Not ready" tone="warn" />
                        </span>
                    </template>
                    <template #subline>{{ item.project.item.line }}</template>
                    <template #trail>
                        <SegmentedControl
                            :label="`Access to ${item.project.label}`"
                            :items="modes(item.project.allowsWorktrees)"
                            :model-value="item.mode"
                            :disabled="disabled || !item.project.isReady"
                            @update:model-value="(mode) => choices.setMode(item.project.id, mode)"
                        />
                    </template>
                </ListItem>
            </template>
        </BoxedList>
        <HintText v-if="items.every((item) => item.mode === 'off')" data-works-in-scratch>No project: works in scratch.</HintText>
    </div>
</template>
