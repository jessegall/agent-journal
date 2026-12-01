<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@library/Button";
import Dialog from "@library/Dialog";
import Icon from "@library/Icon";
import Input from "@library/Input";
import { useAppContext } from "@library/appContext";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { accountsPage, createMainAgent, homePage } from "@library/sessionStarts";
import { computed, ref } from "vue";
import { useStartDriverChoice } from "../../../composables/useStartDriverChoice";
import { keepNewChatDraft, takeNewChatDraft } from "../../../newChatChoice";
import AgentChoiceCard from "./AgentChoiceCard.vue";
import FilesChoice from "./FilesChoice.vue";
import ProjectPicker from "./ProjectPicker.vue";
import type { ProjectLocationData } from "@library/CoreTypes";

/** New chat starts an agent on the chosen account, with an optional project and name. */
const props = defineProps<{ open: boolean; agentName: string }>();
const emit = defineEmits<{ close: []; started: [agentId: string] }>();

const TITLE_MAXIMUM = 120;

const { viewer, startAccounts } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
const choice = useStartDriverChoice(() => takeNewChatDraft(viewerId));
const title = ref("");
const location = ref<ProjectLocationData | null>(null);
const workspaceMode = ref<"direct" | "worktree" | null>(null);
const writesDirectly = ref(false);
const isStarting = ref(false);
const refusal = ref<string | null>(null);
let requestId = newRequestId();

/**
 * Why Start cannot run yet, the one guard Start, every shortcut and its tooltip read; none when it can.
 */
const notReady = computed<string | null>(() => {
    if (startAccounts.value.length === 0) return "The host is still setting up the main agent profile.";
    if (choice.choice() === null) return "Choose a signed-in account, a model and an effort.";
    if (location.value === null) return null;
    if (location.value.refusal !== null) return location.value.refusal;
    if (workspaceMode.value === null) return "Choose how the agent works in the project's files.";

    return null;
});
const startLabel = computed(() => {
    if (isStarting.value) return "Starting…";
    if (refusal.value) return "Start again";

    return "Start";
});

function close(): void {
    if (!isStarting.value) {
        emit("close");
    }
}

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

    router.visit(accountsPage.url({ query: { back: homePage.url({ query: { newChat: "1" } }) } }));
}

function start(): void {
    const chosen = choice.choice();
    const place = location.value;
    const files = workspaceMode.value;

    if (chosen === null || notReady.value !== null || isStarting.value) {
        return;
    }

    const key = requestId;
    isStarting.value = true;
    refusal.value = null;
    keyedPost(
        createMainAgent.url(),
        {
            driver: chosen.family,
            model: chosen.model,
            effort: chosen.effort,
            accountId: chosen.accountId,
            accountRevision: chosen.accountRevision,
            title: title.value.trim() || null,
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
            onAccepted: (flash) => {
                if (typeof flash.createdAgentId === "string") {
                    emit("started", flash.createdAgentId);
                }
            },
            onRefused: (reason) => refuse(`${reason ?? "The chat could not be started"}. Nothing was made.`),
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
    <Dialog :open="props.open" title="New chat" size="lg" placement="top-72" flush mobile-sheet @close="close">
        <div class="flex flex-col px-5 pb-1" data-new-chat-dialog @keydown="startFromAnywhere">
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
                                The host is still setting up the main agent profile.
                            </p>
                        </template>
                        <template v-else-if="choice.startable.value.length === 0">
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
                                @change-defaults="changeDefaults"
                            />
                        </template>
                    </div>
                </div>
                <div class="flex items-start gap-3 py-2.5" data-new-chat-row="project">
                    <span class="w-16 flex-none pt-1.5 text-small text-text-3">Project</span>
                    <div class="min-w-0 flex-1">
                        <ProjectPicker v-model:location="location" :disabled="isStarting" />
                    </div>
                </div>
                <div v-if="location !== null" class="flex items-start gap-3 py-2.5" data-new-chat-row="files">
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
        <template #footer>
            <span class="flex-1" />
            <Button :disabled="isStarting" data-new-chat-cancel @click="close">Cancel</Button>
            <Button
                variant="primary"
                :pending="isStarting"
                :disabled="notReady !== null"
                :title="notReady ?? undefined"
                data-new-chat-start
                @click="start"
                >{{ startLabel }}</Button
            >
        </template>
    </Dialog>
</template>

<style>
[aria-modal="true"]:has([data-new-chat-dialog]) {
    height: min(468px, calc(100dvh - 96px));
    max-width: 500px;
}

[aria-modal="true"]:has([data-new-chat-dialog]) > :first-child {
    height: 52px;
    padding-left: 20px;
    border-bottom: 0;
}

[aria-modal="true"]:has([data-new-chat-dialog]) > :last-child {
    padding: 14px 16px 16px 20px;
    border-top: 0;
}
</style>
