<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@library/Button";
import Icon from "@library/Icon";
import Input from "@library/Input";
import Select from "@library/Select";
import { useAppContext } from "@library/appContext";
import type { NewChatPage } from "@generated/types/chat";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { accountsPage, startAgent } from "@library/sessionStarts";
import { newChat } from "@generated/routes/chat";
import { computed, ref, watch } from "vue";
import { useStartDriverChoice } from "../../../composables/useStartDriverChoice";
import { keepNewChatDraft, takeNewChatDraft } from "../../../newChatChoice";
import AgentChoiceCard from "./AgentChoiceCard.vue";

/**
 * New chat, centered on its page: it starts an agent of the chosen profile, the main agent unless another is picked,
 * on the chosen account with an optional name, and the start opens the new chat.
 */
const props = defineProps<{
    agentName: string;
    profiles: NewChatPage["profiles"];
    selectedProfileKey: NewChatPage["selectedProfileKey"];
}>();

const TITLE_MAXIMUM = 120;

const { viewer, startAccounts } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
const choice = useStartDriverChoice(() => takeNewChatDraft(viewerId));
const title = ref("");
// The page names the profile a chat starts on unless another is chosen.
const profileKey = ref<string | null>(props.selectedProfileKey);
const profileOptions = computed(() => props.profiles.map((profile) => ({ value: profile.key, label: profile.label })));
const isStarting = ref(false);
const refusal = ref<string | null>(null);
let requestId = newRequestId();

/**
 * Why Start cannot run yet, the one guard Start, every shortcut and its tooltip read; none when it can.
 */
const notReady = computed<string | null>(() => {
    if (startAccounts.value.length === 0) return "No driver is set up to start agents yet.";
    if (choice.choice() === null) return "Choose a signed-in account, a model and an effort.";
    if (profileKey.value === null) return "Choose the profile the agent starts on.";

    return null;
});
const startLabel = computed(() => {
    if (isStarting.value) return "Starting…";
    if (refusal.value) return "Start again";

    return "Start";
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

    if (chosen === null || notReady.value !== null || isStarting.value) {
        return;
    }

    const key = requestId;
    isStarting.value = true;
    refusal.value = null;
    keyedPost(
        startAgent.url(),
        {
            name: title.value.trim() || props.agentName,
            profileKey: profileKey.value,
            driver: chosen.family,
            accountId: chosen.accountId,
            model: chosen.model,
            effort: chosen.effort,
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
                <div class="flex items-center gap-3 py-2.5" data-new-chat-row="profile">
                    <span class="w-16 flex-none text-small text-text-3">Profile</span>
                    <Select
                        v-model="profileKey"
                        :options="profileOptions"
                        :disabled="isStarting"
                        aria-label="Profile"
                        data-new-chat-profile
                    />
                </div>
                <div class="flex items-start gap-3 py-2.5" data-new-chat-row="agent">
                    <span class="w-16 flex-none pt-1.5 text-small text-text-3">Agent</span>
                    <div class="min-w-0 flex-1">
                        <template v-if="startAccounts.length === 0">
                            <p role="status" class="text-small text-text-3" data-profile-setup>
                                No driver is set up to start agents yet.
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
                            <AgentChoiceCard :choice="choice" :disabled="isStarting" @change-defaults="changeDefaults" />
                        </template>
                    </div>
                </div>
            </div>
            <template v-if="refusal">
                <p
                    class="m-0 mt-2 flex items-center gap-1.5 text-small text-danger"
                    role="alert"
                    data-new-chat-refusal
                >
                    <Icon name="alert" :size="14" />{{ refusal }}
                </p>
            </template>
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
