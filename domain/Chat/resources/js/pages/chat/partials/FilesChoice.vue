<script setup lang="ts">
import SegmentedControl from "@library/SegmentedControl";
import SegmentedItem from "@library/SegmentedItem";
import Toggle from "@library/Toggle";
import type { ProjectLocationData } from "@library/CoreTypes";
import { computed, watch } from "vue";

type FilesMode = "direct" | "worktree";

/**
 * New chat's Files row: Project files or Worktree, one always chosen once a project is: Worktree where the project
 * allows one, else Project files, applied again whenever the project changes. Project files waits for Allow writes.
 */
const props = withDefaults(
    defineProps<{
        location: ProjectLocationData | null;
        agentName: string;
        disabled: boolean;
        startingMode?: FilesMode;
        // New chat asks here whether the agent may write; a place that chooses read only or writes itself does not.
        asksWrites?: boolean;
    }>(),
    { startingMode: undefined, asksWrites: true },
);
const mode = defineModel<FilesMode | null>("mode", { required: true });
const writesDirectly = defineModel<boolean>("writesDirectly", { default: false });

const ITEMS: readonly { value: FilesMode; label: string }[] = [
    { value: "direct", label: "Project files" },
    { value: "worktree", label: "Worktree" },
];

const project = computed(() => props.location);
const canUseWorktree = computed(() => project.value?.hasWorktree === true);
// Only the modes this project allows take part in the arrow keys, so Worktree is never reached where it is refused.
const allowedItems = computed(() => ITEMS.filter((item) => item.value === "direct" || canUseWorktree.value));
const isDisabled = computed(() => props.disabled || project.value === null);
const branch = computed(() => `journal/${props.agentName.toLowerCase().replace(/\s+/g, "-")}`);
const chosen = computed<FilesMode>({
    get: () => mode.value ?? "direct",
    set: (value) => (mode.value = value),
});

watch(
    () => project.value,
    () => {
        if (project.value === null) {
            mode.value = null;
        } else {
            mode.value = props.startingMode ?? (canUseWorktree.value ? "worktree" : "direct");
        }
        writesDirectly.value = false;
    },
    { immediate: true },
);
</script>

<template>
    <div class="space-y-1.5" data-files-choice>
        <SegmentedControl v-model="chosen" label="Files" :items="allowedItems" :disabled="isDisabled">
            <template #items>
                <SegmentedItem value="direct" :disabled="isDisabled">Project files</SegmentedItem>
                <SegmentedItem
                    value="worktree"
                    :disabled="isDisabled || !canUseWorktree"
                    :title="project !== null && !canUseWorktree ? (project.worktreeRefusal ?? undefined) : undefined"
                    >Worktree</SegmentedItem
                >
            </template>
        </SegmentedControl>
        <template v-if="project !== null && mode === 'direct'">
            <p class="m-0 text-small text-text-3" data-files-line="direct">
                Works in {{ project.label }} itself: its edits and yours are the same files.
            </p>
            <div v-if="asksWrites" class="flex items-center gap-2 text-small text-text-2" data-allow-writes>
                <Toggle v-model="writesDirectly" label="Allow writes" :disabled="disabled" />
                <span aria-hidden="true">Allow writes</span>
            </div>
        </template>
        <template v-else-if="project !== null && mode === 'worktree'">
            <p class="m-0 text-small text-text-3" data-files-line="worktree">
                Its own branch, {{ branch }}, in the project's .journal folder.
            </p>
        </template>
        <template v-if="project !== null && !canUseWorktree">
            <p class="m-0 text-small text-text-3" data-worktree-refusal>{{ project.worktreeRefusal }}</p>
        </template>
    </div>
</template>
