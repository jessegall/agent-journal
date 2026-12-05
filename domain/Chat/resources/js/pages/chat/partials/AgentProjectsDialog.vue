<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import HintText from "@components/Text/HintText.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import type { AgentOptionData, AgentProjectsData } from "@generated/types/chat";
import { changeProjects } from "@generated/routes/chat";
import { keyedPost } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { computed, ref, watch } from "vue";
import { useProjectChoices } from "../../../composables/useProjectChoices";
import ProjectChoices from "./ProjectChoices.vue";

const props = defineProps<{
    agent: AgentOptionData;
    projects?: AgentProjectsData;
    returnFocus?: HTMLElement;
    refusal?: string;
}>();
const emit = defineEmits<{ close: []; reopen: [reason: string] }>();

const choices = useProjectChoices([], null);

// The agent's current projects arrive after the dialog opened, and again after a reopen: the choices start from them.
watch(
    () => props.projects,
    (projects) => {
        const assigned = projects?.assigned ?? [];
        choices.reset(assigned, assigned.find((project) => project.isMain)?.projectId ?? null);
    },
    { immediate: true },
);
const isSending = ref(false);
const localRefusal = ref("");
const shownRefusal = computed(() => localRefusal.value || props.refusal);
let requestId = newRequestId();

const outcome = computed(() => {
    const name = props.agent.name;

    if (props.agent.status.actions.some((action) => action.type === "interrupt")) {
        return `${name} will be asked to stop and restart with these projects and its conversation.`;
    }

    if (props.agent.sessionId !== null) {
        return `${name} will use these projects on its next turn.`;
    }

    return `${name} will use these projects on its next start.`;
});

function save(): void {
    const projects = props.projects;

    if (projects === undefined || projects.isTerminal || isSending.value) {
        return;
    }

    isSending.value = true;
    localRefusal.value = "";
    keyedPost(
        changeProjects.url(props.agent.id),
        { ...choices.body.value, readAtRevision: projects.revision },
        requestId,
        {
            onAccepted: () => emit("close"),
            onRefused: (reason, field) => {
                requestId = newRequestId();
                localRefusal.value = reason ?? "The projects could not be changed.";

                if (field === "readAtRevision") {
                    emit("reopen", localRefusal.value);
                }
            },
            onUncertain: () => {
                localRefusal.value =
                    "We could not confirm the change. Open the dialog again to see the current projects.";
            },
            onFinish: () => (isSending.value = false),
        },
        ["chat"],
    );
}
</script>

<template>
    <Dialog :open="true" :title="`${agent.name}'s projects`" :return-focus="returnFocus" @close="emit('close')">
        <div class="flex min-h-48 flex-col gap-3" data-agent-projects>
            <template v-if="projects === undefined && !shownRefusal">
                <ListSkeleton variant="two" lead label="Loading projects" />
            </template>
            <template v-else-if="projects?.isTerminal">
                <template v-if="projects.terminalPath !== null">
                    <p>{{ projects.terminalPath }}</p>
                </template>
                <HintText>The folder of a terminal chat is fixed by the host machine where it started.</HintText>
            </template>
            <template v-else-if="projects !== undefined">
                <ProjectChoices :projects="projects.choices" :choices="choices" :disabled="isSending" />
                <HintText>{{ outcome }}</HintText>
            </template>
            <template v-if="shownRefusal">
                <p class="text-small text-danger" role="alert">{{ shownRefusal }}</p>
            </template>
        </div>
        <template #footer>
            <Button variant="ghost" @click="emit('close')">{{ projects?.isTerminal ? "Close" : "Cancel" }}</Button>
            <template v-if="projects !== undefined && !projects.isTerminal">
                <Button variant="primary" :pending="isSending" data-save-projects @click="save"> Save </Button>
            </template>
        </template>
    </Dialog>
</template>
