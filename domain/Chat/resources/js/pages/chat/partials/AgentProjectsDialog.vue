<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import BoxedList from "@components/list/BoxedList.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import HintText from "@components/Text/HintText.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import type { AgentOptionData, AgentProjectsData } from "@generated/types/chat";
import { changeProjects } from "@generated/routes/chat";
import { useKeyedForm } from "@shared/keyedPost";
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
const { form: projectForm, send, retry, uncertain, checkingReceipt } = useKeyedForm();
const localRefusal = ref("");
const shownRefusal = computed(() => projectForm.errors.command ?? (localRefusal.value || props.refusal));

function save(): void {
    const projects = props.projects;

    if (projects === undefined || projects.isTerminal || projectForm.processing) {
        return;
    }

    if (uncertain.value !== undefined) {
        void retry();
        return;
    }

    localRefusal.value = "";
    send(
        changeProjects.url(props.agent.id),
        { ...choices.body.value, readAtRevision: projects.revision },
        newRequestId(),
        {
            onAccepted: () => emit("close"),
            onRefused: (reason, field) => {
                localRefusal.value = reason ?? "The projects could not be changed.";

                if (field === "readAtRevision") {
                    emit("reopen", localRefusal.value);
                }
            },
            onUncertain: () => {
                localRefusal.value =
                    "The journal did not confirm the project change.";
            },
        },
        ["chat"],
    );
}
</script>

<template>
    <Dialog :open="true" size="md" title="Projects" :return-focus="returnFocus" @close="emit('close')">
        <template #header><DialogHeader title="Projects" :description="agent.name" @close="emit('close')" /></template>
        <div class="flex min-h-48 flex-col gap-3" data-agent-projects>
            <NoteBox v-if="shownRefusal" tone="danger" role="alert">{{ shownRefusal }}</NoteBox>
            <template v-if="projects === undefined">
                <BoxedList :items="['loading']" :key-of="String">
                    <ListSkeleton variant="two" lead label="Loading projects" />
                </BoxedList>
            </template>
            <template v-else-if="projects.isTerminal">
                <FactList compact>
                    <FactItem v-if="projects.terminalPath !== null" term="Folder">{{ projects.terminalPath }}</FactItem>
                    <FactItem v-if="projects.terminalHost !== null" term="Host">{{ projects.terminalHost }}</FactItem>
                </FactList>
                <HintText>A terminal chat keeps the folder it started in.</HintText>
            </template>
            <template v-else>
                <ProjectChoices :projects="projects.choices" :choices="choices" :disabled="projectForm.processing" />
            </template>
        </div>
        <template #footer>
            <Button variant="ghost" @click="emit('close')">{{ projects?.isTerminal ? "Close" : "Cancel" }}</Button>
            <Button v-if="projects && !projects.isTerminal" variant="primary" :pending="projectForm.processing || checkingReceipt" data-save-projects @click="save">
                {{ uncertain ? "Check change" : "Save" }}
            </Button>
        </template>
    </Dialog>
</template>
