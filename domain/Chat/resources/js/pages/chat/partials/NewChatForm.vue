<script setup lang="ts">
import SettingItem from "@components/display/SettingItem.vue";
import Field from "@components/form/Field.vue";
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import { useAppContext } from "@shared/appContext";
import type { NewChatPage } from "@generated/types/chat";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { startAgent } from "@generated/routes/chat";
import { accountsPage } from "@shared/sessionStarts";
import { newChat } from "@generated/routes/chat";
import { computed, ref, watch } from "vue";
import { useProjectChoices } from "../../../composables/useProjectChoices";
import { useStartDriverChoice } from "../../../composables/useStartDriverChoice";
import { keepNewChatDraft, takeNewChatDraft } from "../../../newChatChoice";
import AgentChoiceCard from "./AgentChoiceCard.vue";
import NewChatAccountSetup from "./NewChatAccountSetup.vue";
import NewChatProjectPicker from "./NewChatProjectPicker.vue";

/**
 * New chat, centered on its page: it starts an agent of the chosen profile, the main agent unless another is picked,
 * on the chosen account with an optional name, and the start opens the new chat.
 */
const props = defineProps<{
    chatName: string;
    profiles: NewChatPage["profiles"];
    defaultProfileKey: NewChatPage["defaultProfileKey"];
    projectChoices: NewChatPage["projectChoices"];
    startProjectId: NewChatPage["startProjectId"];
}>();

const TITLE_MAXIMUM = 120;

const { viewer, startAccounts } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
const profileKey = ref<string | null>(props.defaultProfileKey);
const choice = useStartDriverChoice(
    () => takeNewChatDraft(viewerId),
    (driver) => props.profiles.find((profile) => profile.key === profileKey.value)
        ?.driverDefaults?.drivers.find((entry) => entry.driver === driver),
);
const addedAccountId = ref<string | null>(null);
watch([choice.accounts, addedAccountId], ([accounts, accountId]) => {
    const account = accounts.find((entry) => entry.account.id === accountId);
    if (account !== undefined) {
        choice.chooseAccount(account);
        addedAccountId.value = null;
    }
});
watch(profileKey, () => {
    const account = choice.selectedAccount.value;
    if (account !== undefined) choice.chooseAccount(account);
});
const title = ref("");
const projects = useProjectChoices([], null);
const readyProjects = computed(() => props.projectChoices.filter((project) => project.isReady));

if (props.startProjectId !== null && readyProjects.value.some((project) => project.id === props.startProjectId)) {
    projects.setMode(props.startProjectId, "direct");
}
const profileOptions = computed(() => props.profiles.map((profile) => ({ value: profile.key, label: profile.label })));
const starting = useKeyedForm();
const isStarting = computed(() => starting.form.processing || starting.checkingReceipt.value);
const refusal = ref<string | null>(null);

/**
 * Why Start cannot run yet, the one guard Start, every shortcut and its tooltip read; none when it can.
 */
const notReady = computed<string | null>(() => {
    if (startAccounts.value.length === 0) return "Connect an account to start an agent.";
    if (choice.choice() === null) return "Choose a signed-in account, a model and an effort.";
    if (profileKey.value === null) return "Choose the profile the agent starts on.";

    return null;
});
const startLabel = computed(() => {
    if (isStarting.value) return "Starting…";
    if (starting.uncertain.value !== undefined) return "Check start";
    if (refusal.value) return "Start again";

    return "Start";
});

function refuse(reason: string): void {
    refusal.value = reason;
}

/**
 * Goes to Accounts to change the defaults. A changed choice is kept, so New chat opens on it again; an untouched one
 * is not, so New chat opens on the new defaults.
 */
function changeDefaults(): void {
    const selected = choice.choice();

    if (selected !== null && !choice.isDefault.value) {
        keepNewChatDraft(viewerId, selected);
    }

    router.visit(accountsPage.url({ query: { back: newChat.url() } }));
}

function start(): void {
    if (starting.uncertain.value !== undefined) {
        void starting.retry();

        return;
    }

    const selected = choice.choice();

    if (selected === null || notReady.value !== null || isStarting.value) {
        return;
    }

    refusal.value = null;
    starting.send(
        startAgent.url(),
        {
            title: title.value.trim() || null,
            profileKey: profileKey.value,
            driver: selected.family,
            accountId: selected.accountId,
            model: selected.model,
            effort: selected.effort,
            ...projects.body.value,
        },
        newRequestId(),
        {
            // A refusal's reason is a whole sentence, ending in its own stop.
            onRefused: (reason) => refuse(`${reason ?? "The chat could not be started."} Nothing was made.`),
            // The same key and body are kept, so starting again looks the start up by its key before anything new is made.
            onUncertain: () =>
                (refusal.value = "The journal did not confirm the new chat."),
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
        <form class="flex flex-col" @submit.prevent="start" @keydown="startFromAnywhere">
            <div class="divide-y divide-border">
                <Field inline id="new-chat-name" label="Name" v-slot="{ id }" class="py-2.5" data-new-chat-row="name">
                    <Input
                        :id="id"
                        v-model="title"
                        class="flex-1 border-transparent hover:border-border"
                        :maxlength="TITLE_MAXIMUM"
                        :placeholder="chatName"
                        :disabled="isStarting"
                        autofocus
                        data-new-chat-title
                    />
                </Field>
                <SettingItem compact width="medium" title="Profile" v-slot="{ titleId }" class="py-2.5" data-new-chat-row="profile">
                    <Select
                        v-model="profileKey"
                        :options="profileOptions"
                        :disabled="isStarting"
                        :aria-labelledby="titleId"
                        data-new-chat-profile
                    />
                </SettingItem>
                <NewChatProjectPicker :projects="readyProjects" :choices="projects" :disabled="isStarting" />
                <SettingItem compact title="Agent" class="py-2.5" data-new-chat-row="agent">
                    <NewChatAccountSetup
                        :show-trigger="choice.startable.value.length === 0"
                        :disabled="isStarting"
                        @added="addedAccountId = $event"
                    />
                    <template v-if="choice.startable.value.length > 0">
                        <AgentChoiceCard :choice="choice" :disabled="isStarting" @change-defaults="changeDefaults" />
                    </template>
                </SettingItem>
            </div>
            <template v-if="refusal">
                <p
                    class="m-0 mt-2 flex items-center gap-1.5 text-small text-danger"
                    role="alert"
                    data-new-chat-refusal
                >
                    <Icon name="alert" :size="14" />{{ starting.form.errors.command ?? refusal }}
                </p>
            </template>
            <div class="mt-4 flex" data-new-chat-actions>
                <Button
                    variant="primary"
                    type="submit"
                    :pending="isStarting"
                    :disabled="notReady !== null && starting.uncertain.value === undefined"
                    :title="notReady ?? undefined"
                    data-new-chat-start
                >{{ startLabel }}</Button>
            </div>
        </form>
    </section>
</template>
