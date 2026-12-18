<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { translate } from "@shared/translate";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import SettingItem from "@components/display/SettingItem.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import TextDivider from "@components/layout/TextDivider.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import NewChatAgent from "./partials/NewChatAgent.vue";
import NewChatProjects from "./partials/NewChatProjects.vue";
import LocalProjectConnecting from "./partials/LocalProjectConnecting.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { ChatNewPage } from "@generated/types/chat";
import type { CreationOptionData, LocalProjectStartData } from "@generated/types/core";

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
const PROJECT_FOLDER = "project-folder";
const SEPARATE_COPY = "separate-copy";

// ----------[ State ]----------

const isCancelling = ref(false);
const isAwaitingChat = ref(isConnectingOnOpen());
const chosenProjectValue = ref<string | null>(props.form.defaultProject);
const isPickingProject = ref(props.form.defaultProject === null);
const isOwnName = ref(false);

const values = useForm({
    label: chatNameOf(props.form.defaultProject ?? ""),
    profile: props.form.defaultProfile ?? "",
    project: props.form.defaultProject ?? "",
    folder: PROJECT_FOLDER,
    account: FIRST_ACCOUNT?.id ?? "",
    model: FIRST_ACCOUNT?.models[0] ?? "",
    effort: FIRST_ACCOUNT?.defaultEffort ?? "",
});

// ----------[ Computed ]----------

const profileOptions = computed(() => [
    { value: "", label: props.form.noProfileLabel },
    ...props.form.profiles.map((choice) => ({ value: choice.value, label: choice.label })),
]);

const projectRows = computed(() => [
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
const isWorkspaceShown = computed(() => isProjectChosen.value && values.project !== "" && !startCommand.value);
const chosenProject = computed(() => props.form.projects.find((choice) => choice.option.value === values.project));
const connecting = computed(() => props.form.localStarts.find(isConnecting));
const shownStart = computed(() => connecting.value ?? (isAwaitingChat.value ? props.form.localStarts[0] : undefined));
const startCommand = computed(() => chosenProject.value?.startCommand ?? null);
const workspaceItems = computed(() => props.form.folderOptions.map(workspaceItemOf));
const refusal = computed(() => Object.values(values.errors)[0]);

// ----------[ Watchers ]----------

watch(chosenProject, chooseOfferedWorkspace, { immediate: true });
watch(() => props.form.startedChatHref, openStartedChat, { immediate: true });

// ----------[ Lifecycle ]----------

chooseProfile(values.profile);

// ----------[ Methods ]----------

function isWorkspaceOff(option: CreationOptionData): boolean {
    if (option.value === PROJECT_FOLDER) return chosenProject.value?.isFolderOffered === false;

    return option.value === SEPARATE_COPY && chosenProject.value?.isCopyOffered === false;
}

function workspaceItemOf(option: CreationOptionData) {
    return {
        value: option.value,
        label: option.label,
        disabled: isWorkspaceOff(option),
        hint: isWorkspaceOff(option) ? offReasonOf(option) : (option.note ?? undefined),
    };
}

function chatNameOf(project: string): string {
    return props.form.chatNames.find((name) => (name.project ?? "") === project)?.name ?? "";
}

function chooseProject(value: string): void {
    chosenProjectValue.value = value;
    values.project = value;
    isPickingProject.value = false;

    if (!isOwnName.value) values.label = chatNameOf(value);
}

function rename(label: string): void {
    values.label = label;
    isOwnName.value = label !== "";
}

function offReasonOf(option: CreationOptionData): string {
    return option.value === PROJECT_FOLDER ? props.form.busyFolderNote : props.form.copyUnavailableNote;
}

function chooseOfferedWorkspace(): void {
    if (chosenProject.value?.isFolderOffered === false) {
        values.folder = SEPARATE_COPY;

        return;
    }

    if (chosenProject.value?.isCopyOffered === false) values.folder = PROJECT_FOLDER;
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
    const next = window.location.pathname + window.location.search;

    router.post(
        localStart.createHref,
        { next, startsChat: true },
        { only: ["form"], preserveState: true, preserveScroll: true, onSuccess: () => (isAwaitingChat.value = true) },
    );
}

function cancelConnecting(): void {
    if (connecting.value === undefined) return;

    isCancelling.value = true;
    isAwaitingChat.value = false;

    router.delete(connecting.value.cancelHref, {
        only: ["form"],
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isCancelling.value = false),
    });
}

function isConnectingOnOpen(): boolean {
    return props.form.localStarts.some(isConnecting);
}

function isConnecting(start: LocalProjectStartData): boolean {
    return Boolean(start.command && start.expiresAt);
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
                <LocalProjectConnecting :start="shownStart" :is-cancelling="isCancelling" @cancel="cancelConnecting" />
            </template>
            <form v-show="!shownStart" class="flex flex-col gap-5" @submit.prevent="start">
                <div class="flex flex-col gap-1.5" data-new-chat-row="project">
                    <span class="text-small text-text-3">{{ form.projectLabel }}</span>
                    <NewChatProjects
                        v-model:open="isPickingProject"
                        :label="form.projectLabel"
                        :rows="projectRows"
                        :chosen="chosenProjectValue"
                        @choose="chooseProject"
                    >
                        <template v-if="isWorkspaceShown">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-3 py-2"
                                data-new-chat-row="folder"
                            >
                                <span class="text-small text-text-3">{{ form.folderLabel }}</span>
                                <SegmentedControl
                                    v-model="values.folder"
                                    data-new-chat-folder
                                    :label="form.folderLabel"
                                    :items="workspaceItems"
                                    :disabled="values.processing"
                                />
                            </div>
                        </template>
                    </NewChatProjects>
                    <template v-if="isPickingProject">
                        <TextDivider :text="form.otherWaysLabel" class="mt-3.5 mb-1" />
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" data-new-chat-ways>
                            <template v-for="way in connectWays" :key="way.value">
                                <SecondaryButton :href="way.href" size="large" is-wide data-new-chat-way>
                                    <Icon :name="way.icon" :size="14" />
                                    {{ way.label }}
                                </SecondaryButton>
                            </template>
                            <template v-for="way in localWays" :key="way.value">
                                <SecondaryButton
                                    size="large"
                                    is-wide
                                    data-new-chat-local
                                    @click="connectLocalProject(way.start)"
                                >
                                    <Icon :name="way.icon" :size="14" />
                                    {{ way.label }}
                                </SecondaryButton>
                            </template>
                        </div>
                    </template>
                </div>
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
                    <div class="flex flex-col gap-1.5" data-new-chat-row="profile">
                        <div class="rounded-card border border-border-2 bg-bg">
                            <SettingItem
                                v-slot="{ titleId }"
                                compact
                                width="medium"
                                :title="form.nameLabel"
                                class="px-3 py-2.5"
                                data-new-chat-row="name"
                            >
                                <div class="flex flex-col">
                                    <Input
                                        :model-value="values.label"
                                        :maxlength="120"
                                        :placeholder="form.namePlaceholder"
                                        :disabled="values.processing"
                                        :aria-labelledby="titleId"
                                        data-new-chat-title
                                        @update:model-value="rename"
                                    />
                                    <template v-if="chosenName?.note && !isOwnName">
                                        <p class="m-0 mt-1.5 text-small text-text-3" data-new-chat-name-note>
                                            {{ chosenName.note }}
                                        </p>
                                    </template>
                                </div>
                            </SettingItem>
                            <SettingItem
                                v-slot="{ titleId }"
                                compact
                                width="medium"
                                :title="form.profileLabel"
                                class="border-t border-line px-3 py-2.5"
                            >
                                <Select
                                    :model-value="values.profile"
                                    :options="profileOptions"
                                    :placeholder="form.noProfileLabel"
                                    :disabled="values.processing"
                                    :aria-labelledby="titleId"
                                    data-new-chat-profile
                                    @update:model-value="chooseProfile"
                                />
                            </SettingItem>
                            <div class="border-t border-line px-3">
                                <NewChatAgent
                                    v-model:account="values.account"
                                    v-model:model="values.model"
                                    v-model:effort="values.effort"
                                    :form="form"
                                    :disabled="values.processing"
                                />
                            </div>
                        </div>
                    </div>
                    <template v-if="refusal">
                        <FieldNote tone="error" class="flex items-center gap-1.5" role="alert" data-new-chat-refusal>
                            <Icon name="alert" :size="14" />
                            {{ refusal }}
                        </FieldNote>
                    </template>
                    <div class="flex" data-new-chat-actions>
                        <PrimaryButton
                            type="submit"
                            :pending="values.processing"
                            :disabled="form.accounts.length === 0"
                            data-new-chat-start
                        >
                            {{ form.startLabel }}
                        </PrimaryButton>
                    </div>
                </template>
            </form>
        </section>
    </div>
</template>
