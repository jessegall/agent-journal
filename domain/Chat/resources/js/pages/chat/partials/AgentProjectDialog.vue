<script setup lang="ts">
import type { AgentOptionData } from "@generated/types/chat";
import type { ProjectLocationData } from "@library/CoreTypes";
import Button from "@library/Button";
import Dialog from "@library/Dialog";
import SegmentedControl from "@library/SegmentedControl";
import { computed, nextTick, ref, shallowRef, watch } from "vue";
import { type AccessChoice, seenAgentProject, useAgentProject } from "../../../composables/useAgentProject";
import FilesChoice from "./FilesChoice.vue";
import ProjectPicker from "./ProjectPicker.vue";

type Setting = "off" | "read_only" | "writable";
type Row = ReturnType<typeof seenAgentProject>["rows"][number];

/**
 * An agent's access to each of its projects, edited one project at a time: the saved access beside the access it
 * holds now, a change that waits for its session, a stop not yet confirmed and a failure to retry. Drafts survive a
 * refused save, so a conflict is read and the choice saved again.
 */
const props = defineProps<{ agent: AgentOptionData }>();
const emit = defineEmits<{ close: [] }>();
const seen = shallowRef(seenAgentProject(props.agent));
const drafts = ref<Record<string, Setting>>({});
const sentProject = ref<string | null>(null);
const location = shallowRef<ProjectLocationData | null>(null);
const mode = ref<"direct" | "worktree" | null>(null);
const added = ref<"read_only" | "writable">("read_only");
const change = useAgentProject();

const SETTINGS = [
    { value: "off", label: "Off" },
    { value: "read_only", label: "Read only" },
    { value: "writable", label: "Writes" },
] as const;
const ADDED = SETTINGS.filter((item) => item.value !== "off");
const SETTING_WORDS: Record<Setting, string> = { off: "off", read_only: "read only", writable: "writable" };

function draftOf(row: Row): Setting {
    return drafts.value[row.projectId] ?? row.desired;
}

function chooseDraft(row: Row, setting: Setting): void {
    drafts.value = { ...drafts.value, [row.projectId]: setting };
    change.forget();
}

function statusLine(row: Row): string | null {
    if (row.status === "pending") return `Saved as ${SETTING_WORDS[row.desired]}; it applies once its session ends.`;
    if (row.status === "stopping") {
        return (
            `Saved as ${SETTING_WORDS[row.desired]}. Stopping, access unconfirmed: it may still use ` +
            `${SETTING_WORDS[row.effective]} until the stop is confirmed.`
        );
    }
    if (row.status === "failed")
        return `Saving ${SETTING_WORDS[row.desired]} failed: ${row.failureReason ?? "no reason given"}`;
    return null;
}

function rowChoice(row: Row, setting: Setting): AccessChoice | null {
    if (setting === "off") return { project: row.projectId, access: "off" };
    if (row.place === null) return null;
    return { project: row.projectId, access: setting, place: row.place };
}

function saveRow(row: Row, setting: Setting): void {
    const choice = rowChoice(row, setting);
    if (choice === null) return;
    sentProject.value = row.projectId;
    change.send(seen.value, choice, () => emit("close"), refreshSeen);
}

const addReason = computed(() => {
    const place = location.value;
    if (place === null) return "Choose a project to add.";
    if (place.refusal !== null) return place.refusal;
    if (mode.value === "worktree" && !place.hasWorktree) return place.worktreeRefusal ?? "Worktree is unavailable.";
    if (mode.value === null) return "Choose how the agent works in the project's files.";
    return null;
});

function addProject(): void {
    const place = location.value;
    if (addReason.value !== null || place === null || mode.value === null) return;
    sentProject.value = null;
    change.send(
        seen.value,
        {
            project: null,
            access: added.value,
            place: `${place.sourceType}:${place.sourceId}:${mode.value}`,
        },
        () => emit("close"),
        refreshSeen,
    );
}

watch([mode, added, location], change.forget, { flush: "sync" });

function close(): void {
    if (!change.pending.value) emit("close");
}

/** Reads the agent as it is now after a refusal; the owner's drafts stay. */
function refreshSeen(): void {
    void nextTick(() => {
        seen.value = seenAgentProject(props.agent);
    });
}
</script>

<template>
    <Dialog :open="true" :title="`${seen.name}'s projects`" @close="close">
        <div class="space-y-3" data-agent-project-dialog>
            <p v-if="seen.rows.length === 0" class="m-0 text-small text-text-3" data-no-agent-projects>
                It has no project. Add one below.
            </p>
            <div
                v-for="row in seen.rows"
                :key="row.projectId"
                class="space-y-1"
                :data-agent-project-row="row.projectId"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="min-w-0 truncate"
                        >{{ row.project }}
                        <small class="text-text-3" data-effective-access
                            >in effect: {{ SETTING_WORDS[row.effective] }}</small
                        >
                    </span>
                    <SegmentedControl
                        :label="`What ${row.project} allows`"
                        :items="SETTINGS"
                        :disabled="change.pending.value"
                        :model-value="draftOf(row)"
                        @update:model-value="(setting) => chooseDraft(row, setting)"
                    />
                </div>
                <p v-if="statusLine(row)" class="m-0 text-small text-text-2" :data-access-status="row.status">
                    {{ statusLine(row) }}
                </p>
                <p
                    v-if="sentProject === row.projectId && change.refusal.value"
                    class="m-0 text-small text-danger"
                    role="alert"
                >
                    {{ change.refusal.value }}
                </p>
                <div class="flex gap-2">
                    <Button
                        v-if="draftOf(row) !== row.desired"
                        :disabled="change.pending.value"
                        data-save-project-access
                        @click="saveRow(row, draftOf(row))"
                        >Save</Button
                    >
                    <Button
                        v-if="row.status === 'failed' && draftOf(row) === row.desired"
                        :disabled="change.pending.value"
                        data-retry-project-access
                        @click="saveRow(row, row.desired)"
                        >Retry</Button
                    >
                </div>
            </div>
            <div class="space-y-2 border-t border-border pt-3" data-add-agent-project>
                <ProjectPicker v-model:location="location" every-project :disabled="change.pending.value" />
                <template v-if="location !== null">
                    <FilesChoice
                        v-model:mode="mode"
                        :asks-writes="false"
                        :location="location"
                        :agent-name="seen.name"
                        :disabled="change.pending.value"
                    />
                    <SegmentedControl
                        label="What the added project allows"
                        :items="ADDED"
                        :disabled="change.pending.value"
                        v-model="added"
                    />
                </template>
                <p v-if="addReason" class="m-0 text-small text-text-3" data-agent-project-reason>{{ addReason }}</p>
                <p v-if="sentProject === null && change.refusal.value" class="m-0 text-small text-danger" role="alert">
                    {{ change.refusal.value }}
                </p>
                <Button
                    variant="primary"
                    :disabled="change.pending.value || addReason !== null"
                    data-add-project-access
                    @click="addProject"
                    >Add</Button
                >
            </div>
            <p class="m-0 text-small text-text-3">
                Each project changes on its own; the others keep their access.
                <template v-if="seen.hasSession">
                    Taking access away interrupts its turn and stops its session; added access applies once the session
                    ends.
                </template>
                Turning off the project it works in releases the tasks and plans it holds there.
            </p>
        </div>
        <template #footer>
            <Button :disabled="change.pending.value" @click="close">Close</Button>
        </template>
    </Dialog>
</template>
