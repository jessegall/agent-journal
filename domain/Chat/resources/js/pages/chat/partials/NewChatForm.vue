<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@library/Button";
import Icon from "@library/Icon";
import Input from "@library/Input";
import Toggle from "@library/Toggle";
import { useAppContext } from "@library/appContext";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { accountsPage, startNewAgent } from "@library/sessionStarts";
import { newChat } from "@generated/routes/chat";
import { computed, ref, watch } from "vue";
import { useStartDriverChoice } from "../../../composables/useStartDriverChoice";
import { keepNewChatDraft, takeNewChatDraft } from "../../../newChatChoice";
import AgentChoiceCard from "./AgentChoiceCard.vue";
import FilesChoice from "./FilesChoice.vue";
import ProjectPicker from "./ProjectPicker.vue";
import type { ProjectLocationData } from "@library/CoreTypes";

/**
 * New chat, centered on its page: it starts an agent on the chosen account, with an optional project and name, and the
 * start opens the new chat.
 */
defineProps<{ agentName: string }>();

const TITLE_MAXIMUM = 120;

const { viewer, startAccounts, installation } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
// Whether the agent runs on the machine itself, with its command line and logins, in no project.
const onMachine = ref(false);
const choice = useStartDriverChoice(
    () => takeNewChatDraft(viewerId),
    () => onMachine.value,
);
const title = ref("");
const location = ref<ProjectLocationData | null>(null);

/**
 * Where the agent runs: on this machine, on the machine of a linked folder with the sign-in it keeps there, or in a
 * container.
 */
const placeNote = computed(() => {
    if (onMachine.value) return "It runs on this machine itself, with its command line, logins and tools, in no project.";
    if (location.value?.sourceType === "binding") {
        return `It runs on ${location.value.machine}, signed in with the sign-in that machine keeps for this project.`;
    }

    return "It runs in a container, apart from this machine.";
});
const workspaceMode = ref<"direct" | "worktree" | null>(null);
const writesDirectly = ref(false);
const isStarting = ref(false);
const refusal = ref<string | null>(null);
let requestId = newRequestId();

/**
 * Why Start cannot run yet, the one guard Start, every shortcut and its tooltip read; none when it can.
 */
const notReady = computed<string | null>(() => {
    if (startAccounts.value.length === 0) return "The host is still setting up the agent profile.";
    if (choice.choice() === null) {
        return onMachine.value ? "Choose a driver, a model and an effort." : "Choose a signed-in account, a model and an effort.";
    }
    if (onMachine.value || location.value === null) return null;
    if (location.value.refusal !== null) return location.value.refusal;
    if (workspaceMode.value === null) return "Choose how the agent works in the project's files.";

    return null;
});
const startLabel = computed(() => {
    if (isStarting.value) return "Starting…";
    if (refusal.value) return "Start again";

    return "Start";
});

// On the machine the chosen driver stays, else its first; back in a container the defaults return when no account is chosen.
watch(onMachine, (isOn) => {
    if (isOn && choice.chosenDriver.value === undefined && choice.allDrivers.value[0] !== undefined) {
        choice.chooseDriver(choice.allDrivers.value[0]);
    }

    if (!isOn && choice.choice() === null) {
        choice.useDefaults();
    }
});

function refuse(reason: string): void {
    refusal.value = reason;
    requestId = newRequestId();
}

/**
 * Goes to Accounts to change the defaults. A changed choice is kept, so New chat opens on it again; an untouched one
 * is not, so New chat opens on the new defaults.
 */
function changeDefaults(): void {
    const chosen = choice.choice();

    if (chosen !== null && !choice.isDefault.value) {
        keepNewChatDraft(viewerId, chosen);
    }

    router.visit(accountsPage.url({ query: { back: newChat.url() } }));
}

function start(): void {
    const chosen = choice.choice();
    const place = onMachine.value ? null : location.value;
    const files = workspaceMode.value;

    if (chosen === null || notReady.value !== null || isStarting.value) {
        return;
    }

    const key = requestId;
    isStarting.value = true;
    refusal.value = null;
    keyedPost(
        startNewAgent.url(),
        {
            driver: chosen.family,
            model: chosen.model,
            effort: chosen.effort,
            accountId: chosen.accountId,
            accountRevision: chosen.accountRevision,
            title: title.value.trim() || null,
            place: onMachine.value ? "machine" : "container",
            ...(place === null
                ? {}
                : {
                      sourceType: place.sourceType,
                      sourceId: place.sourceId,
                      workspaceMode: files,
                      // A worktree is the agent's own to write in; the project's own files only when writes are allowed.
                      access: files === "worktree" || writesDirectly.value ? "writable" : "read_only",
                  }),
        },
        key,
        {
            // A refusal's reason is a whole sentence, ending in its own stop.
            onRefused: (reason) => refuse(`${reason ?? "The chat could not be started."} Nothing was made.`),
            // The same key and body are kept, so starting again looks the start up by its key before anything new is made.
            onUncertain: () =>
                (refusal.value = "We could not confirm the chat started; Start again finds it if it did."),
            onFinish: () => (isStarting.value = false),
        },
    );
}

function startFromAnywhere(event: KeyboardEvent): void {
    if (event.key === "Enter" && (event.metaKey || event.ctrlKey)) {
        event.preventDefault();
        start();
    }
}
</script>

<template>
    <section class="m-auto flex w-full max-w-125 flex-col gap-3" aria-labelledby="new-chat-title" data-new-chat-form>
        <h1 id="new-chat-title" class="m-0 text-title font-medium text-text">New chat</h1>
        <div class="flex flex-col" @keydown="startFromAnywhere">
            <div class="divide-y divide-border">
                <div class="flex items-center gap-3 py-2.5" data-new-chat-row="name">
                    <label for="new-chat-name" class="w-16 flex-none text-small text-text-3">Name</label>
                    <Input
                        id="new-chat-name"
                        v-model="title"
                        class="flex-1 border-transparent hover:border-border"
                        :maxlength="TITLE_MAXIMUM"
                        :placeholder="agentName"
                        :disabled="isStarting"
                        aria-label="Name"
                        autofocus
                        data-new-chat-title
                        @keydown.enter.prevent="start"
                    />
                </div>
                <div class="flex items-start gap-3 py-2.5" data-new-chat-row="agent">
                    <span class="w-16 flex-none pt-1.5 text-small text-text-3">Agent</span>
                    <div class="min-w-0 flex-1">
                        <template v-if="startAccounts.length === 0">
                            <p role="status" class="text-small text-text-3" data-profile-setup>
                                The host is still setting up the agent profile.
                            </p>
                        </template>
                        <template v-else-if="!onMachine && choice.startable.value.length === 0">
                            <div class="flex items-center gap-2.5" data-no-account>
                                <Icon name="users" :size="14" />
                                <b class="text-title font-medium text-text">No account is signed in</b>
                                <span class="flex-1"></span>
                                <Button variant="primary" :href="accountsPage.url()" data-add-account
                                    >Add an account</Button
                                >
                            </div>
                        </template>
                        <template v-else>
                            <AgentChoiceCard
                                :choice="choice"
                                :disabled="isStarting"
                                :is-on-machine="onMachine"
                                @change-defaults="changeDefaults"
                            />
                        </template>
                    </div>
                </div>
                <template v-if="installation.canRunOnMachine">
                    <div class="flex items-start gap-3 py-2.5" data-new-chat-row="machine">
                        <span class="w-16 flex-none pt-0.5 text-small text-text-3">Machine</span>
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <Toggle
                                v-model="onMachine"
                                label="Run on this machine"
                                :disabled="isStarting"
                                data-new-chat-machine
                            />
                            <p class="m-0 text-small text-text-3">{{ placeNote }}</p>
                        </div>
                    </div>
                </template>
                <template v-if="!onMachine">
                    <div class="flex items-start gap-3 py-2.5" data-new-chat-row="project">
                        <span class="w-16 flex-none pt-1.5 text-small text-text-3">Project</span>
                        <div class="min-w-0 flex-1">
                            <ProjectPicker v-model:location="location" :disabled="isStarting" />
                        </div>
                    </div>
                    <template v-if="location !== null">
                        <div class="flex items-start gap-3 py-2.5" data-new-chat-row="files">
                            <span class="w-16 flex-none pt-1 text-small text-text-3">Files</span>
                            <div class="min-w-0 flex-1">
                                <FilesChoice
                                    v-model:mode="workspaceMode"
                                    v-model:writes-directly="writesDirectly"
                                    :location="location"
                                    :agent-name="agentName"
                                    :disabled="isStarting"
                                />
                            </div>
                        </div>
                    </template>
                </template>
            </div>
            <p
                v-if="refusal"
                class="m-0 mt-2 flex items-center gap-1.5 text-small text-danger"
                role="alert"
                data-new-chat-refusal
            >
                <Icon name="alert" :size="14" />{{ refusal }}
            </p>
        </div>
        <div class="flex justify-end">
            <Button
                variant="primary"
                :pending="isStarting"
                :disabled="notReady !== null"
                :title="notReady ?? undefined"
                data-new-chat-start
                @click="start"
                >{{ startLabel }}</Button
            >
        </div>
    </section>
</template>
