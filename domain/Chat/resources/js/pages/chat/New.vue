<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { translate } from "@shared/translate";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import NewChatAgent from "./partials/NewChatAgent.vue";
import NewChatFolder from "./partials/NewChatFolder.vue";
import NewChatProjects from "./partials/NewChatProjects.vue";
import NewChatSettings from "./partials/NewChatSettings.vue";
import NewChatStart from "./partials/NewChatStart.vue";
import NewChatWays from "./partials/NewChatWays.vue";
import LocalProjectConnecting from "./partials/LocalProjectConnecting.vue";
import type { ChatNewPage, LocalProjectStartData } from "@generated/types/chat";
import type { CreationOptionData } from "@generated/types/core";

/**
 * The page that starts a new chat, as the design draws it: first the project it starts in, or none, with the other ways
 * to get one beside it; then its name, taken from the project, and the profile with the account, model and effort, then
 * Start chat. The form grows downward from a fixed space at the top.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ChatNewPage>>();

const FIRST_ACCOUNT = props.form.accounts[0];
const NO_PROJECT_ICON = "dash" as const;
const CONNECT_ICON = "plus" as const;
const LOCAL_ICON = "laptop" as const;
const KEEPS_FORM = { only: ["form"], preserveState: true, preserveScroll: true };

// ----------[ State ]----------

const isAwaitingChat = ref(findConnectingStart() !== undefined);
const chosenProjectValue = ref<string | null>(props.form.defaultProject);
const isPickingProject = ref(props.form.defaultProject === null);
const isCustomName = ref(false);

const values = useForm({
    label: chatNameOf(props.form.defaultProject ?? ""),
    profile: props.form.defaultProfile ?? "",
    project: props.form.defaultProject ?? "",
    folder: "",
    account: FIRST_ACCOUNT?.id ?? "",
    model: FIRST_ACCOUNT?.models[0] ?? "",
    effort: FIRST_ACCOUNT?.defaultEffort ?? "",
});

const localProject = useForm({});
const cancellation = useForm({});

// ----------[ Computed ]----------

const projectItems = computed(() => [
    { value: "", label: props.form.noProjectLabel, line: props.form.noProjectLine, icon: NO_PROJECT_ICON },
    ...openableProjects.value.map((choice) => ({
        value: choice.option.value,
        label: choice.option.label,
        line: choice.option.note ?? "",
        icon: choice.option.icon ?? "folder",
        disabled: choice.option.isUnavailable,
    })),
]);

const openableProjects = computed(() => props.form.projects.filter((choice) => choice.option.href === null));

const connectWays = computed(() =>
    props.form.projects
        .filter((choice) => choice.option.href !== null)
        .map((choice) => ({
            value: choice.option.value,
            label: choice.option.label,
            href: choice.option.href ?? undefined,
            icon: choice.option.icon ?? CONNECT_ICON,
        })),
);

const localWays = computed(() =>
    props.form.localStarts.map((start) => ({
        value: start.option.value,
        label: start.option.label,
        icon: start.option.icon ?? LOCAL_ICON,
        start,
    })),
);

const chosenName = computed(() => props.form.chatNames.find((name) => (name.project ?? "") === values.project));
const isProjectChosen = computed(() => chosenProjectValue.value !== null && !isPickingProject.value);

const isWorkspaceShown = computed(
    () => isProjectChosen.value && workspaceItems.value.length > 0 && !startCommand.value,
);

const chosenProject = computed(() => props.form.projects.find((choice) => choice.option.value === values.project));
const connecting = computed(findConnectingStart);
const shownStart = computed(() => connecting.value ?? (isAwaitingChat.value ? props.form.localStarts[0] : undefined));
const startCommand = computed(() => chosenProject.value?.startCommand ?? null);
const workspaceItems = computed(() => (chosenProject.value?.folders ?? []).map(workspaceItemOf));
const isStartable = computed(() => props.form.accounts.length > 0 && !chosenProject.value?.option.isUnavailable);
const refusal = computed(() => Object.values(values.errors)[0]);

// ----------[ Watchers ]----------

watch(chosenProject, chooseOfferedWorkspace, { immediate: true });
watch(() => props.form.startedChatHref, openStartedChat, { immediate: true });

// ----------[ Lifecycle ]----------

chooseProfile(values.profile);

// ----------[ Methods ]----------

function workspaceItemOf(option: CreationOptionData) {
    return {
        value: option.value,
        label: option.label,
        disabled: option.isUnavailable,
        hint: option.note ?? undefined,
    };
}

function chatNameOf(project: string): string {
    return props.form.chatNames.find((name) => (name.project ?? "") === project)?.name ?? "";
}

function chooseProject(value: string): void {
    chosenProjectValue.value = value;
    values.project = value;
    isPickingProject.value = false;

    if (!isCustomName.value) values.label = chatNameOf(value);
}

function rename(label: string): void {
    values.label = label;
    isCustomName.value = label !== "";
}

function chooseOfferedWorkspace(): void {
    const offered = (chosenProject.value?.folders ?? []).filter((folder) => !folder.isUnavailable);
    const isStillOffered = offered.some((folder) => folder.value === values.folder);

    if (!isStillOffered) values.folder = offered[0]?.value ?? "";
}

function chooseProfile(value: string | null): void {
    values.profile = value ?? "";
    const chosen = props.form.profiles.find((choice) => choice.value === value);
    const account = props.form.accounts.find((choice) => choice.id === values.account);

    if (chosen === undefined || account === undefined) return;

    if (account.models.includes(chosen.model)) values.model = chosen.model;

    if (account.efforts.includes(chosen.effort)) values.effort = chosen.effort;
}

function connectLocalProject(localStart: LocalProjectStartData): void {
    localProject
        .transform(() => ({ next: props.form.connectingHref }))
        .post(localStart.createHref, { ...KEEPS_FORM, onSuccess: () => (isAwaitingChat.value = true) });
}

function cancelConnecting(): void {
    if (connecting.value === undefined) return;

    isAwaitingChat.value = false;
    cancellation.delete(connecting.value.cancelHref, KEEPS_FORM);
}

function findConnectingStart(): LocalProjectStartData | undefined {
    return props.form.isConnecting ? props.form.localStarts.find(isConnecting) : undefined;
}

function isConnecting(start: LocalProjectStartData): boolean {
    return Boolean(start.command || start.renewal);
}

function openStartedChat(href: string | null): void {
    if (href && isAwaitingChat.value) router.visit(href);
}

function start(): void {
    values
        .transform((data) => ({ ...data, label: data.label === "" ? props.form.namePlaceholder : data.label }))
        .post(props.form.url);
}
</script>

<template>
    <div class="h-full min-h-0 overflow-y-auto px-4" data-new-chat-page>
        <section
            class="mx-auto flex w-full max-w-125 flex-col gap-5 pt-22 pb-12"
            aria-labelledby="new-chat-title"
            data-new-chat-form
        >
            <h1 id="new-chat-title" class="m-0 text-title font-medium text-text">{{ form.title }}</h1>
            <template v-if="shownStart">
                <LocalProjectConnecting
                    :start="shownStart"
                    :is-cancelling="cancellation.processing"
                    @cancel="cancelConnecting"
                />
            </template>
            <form v-show="!shownStart" class="flex flex-col gap-5" @submit.prevent="start">
                <NewChatProjects
                    v-model:open="isPickingProject"
                    :label="form.projectLabel"
                    :items="projectItems"
                    :chosen="chosenProjectValue"
                    @choose="chooseProject"
                >
                    <template v-if="isWorkspaceShown">
                        <NewChatFolder
                            v-model="values.folder"
                            :label="form.folderLabel"
                            :items="workspaceItems"
                            :disabled="values.processing"
                        />
                    </template>
                </NewChatProjects>
                <template v-if="isPickingProject">
                    <NewChatWays
                        :label="form.moreWaysLabel"
                        :connect-ways="connectWays"
                        :local-ways="localWays"
                        @connect="connectLocalProject"
                    />
                </template>
                <template v-if="isProjectChosen && startCommand">
                    <div class="flex flex-col gap-2" data-new-chat-start-command>
                        <p class="m-0 text-small text-text-2">{{ form.startCommandLine }}</p>
                        <TerminalCommand
                            :command="startCommand"
                            :copy-label="translate('core.frontend.display.copyable_text.copy')"
                            :copied-label="translate('core.frontend.display.copyable_text.copied')"
                        />
                    </div>
                </template>
                <template v-else-if="isProjectChosen">
                    <NewChatSettings
                        :form="form"
                        :values="values"
                        :name-note="isCustomName ? null : chosenName?.note"
                        @rename="rename"
                        @choose-profile="chooseProfile"
                    >
                        <NewChatAgent
                            v-model:account="values.account"
                            v-model:model="values.model"
                            v-model:effort="values.effort"
                            :form="form"
                            :disabled="values.processing"
                        />
                    </NewChatSettings>
                    <NewChatStart
                        :label="form.startLabel"
                        :refusal="refusal"
                        :pending="values.processing"
                        :disabled="!isStartable"
                    />
                </template>
            </form>
        </section>
    </div>
</template>
