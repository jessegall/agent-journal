<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { translate } from "@shared/translate";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import NewChatAgent from "./partials/NewChatAgent.vue";
import LocalProjectConnecting from "./partials/LocalProjectConnecting.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { ChatNewPage } from "@generated/types/chat";
import type { CreationOptionData, LocalProjectStartData } from "@generated/types/core";

/**
 * The page that starts a new chat, as the design draws it: its name, the profile and project it starts from, the
 * workspace on that project, and the agent card with the account, model and effort, then Start chat.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ChatNewPage>>();

const FIRST_ACCOUNT = props.form.accounts[0];
const NO_PROJECT_ICON = "dash" as const;
const PROJECT_FOLDER = "project-folder";
const SEPARATE_COPY = "separate-copy";

// ----------[ State ]----------

const values = useForm({
    label: "",
    profile: props.form.defaultProfile ?? "",
    project: props.form.defaultProject ?? "",
    folder: PROJECT_FOLDER,
    account: FIRST_ACCOUNT?.id ?? "",
    model: FIRST_ACCOUNT?.models[0] ?? "",
    effort: FIRST_ACCOUNT?.defaultEffort ?? "",
});

const isCancelling = ref(false);
const isAwaitingChat = ref(isConnectingOnOpen());

// ----------[ Computed ]----------

const profileOptions = computed(() => [
    { value: "", label: props.form.noProfileLabel },
    ...props.form.profiles.map((choice) => ({ value: choice.value, label: choice.label })),
]);

const projectOptions = computed(() => [
    { value: "", label: props.form.noProjectLabel, note: props.form.noProjectLine, icon: NO_PROJECT_ICON },
    ...props.form.projects.map((choice) => ({
        value: choice.option.value,
        label: choice.option.label,
        disabled: choice.option.isUnavailable,
        note: choice.option.note,
        href: choice.option.href,
        icon: choice.option.icon,
    })),
    ...props.form.localStarts.map((start) => ({
        value: start.option.value,
        label: start.option.label,
        note: start.option.note,
        icon: start.option.icon,
    })),
]);

const chosenProject = computed(() => props.form.projects.find((choice) => choice.option.value === values.project));
const chosenLocalStart = computed(() => props.form.localStarts.find((start) => start.option.value === values.project));
const connecting = computed(() => props.form.localStarts.find(isConnecting));
const shownStart = computed(() => connecting.value ?? (isAwaitingChat.value ? props.form.localStarts[0] : undefined));
const startCommand = computed(() => chosenProject.value?.startCommand ?? null);
const startsElsewhere = computed(() => Boolean(startCommand.value) || chosenLocalStart.value !== undefined);
const workspaceOptions = computed(() => props.form.folderOptions.map(workspaceOptionOf));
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

function workspaceOptionOf(option: CreationOptionData) {
    return {
        value: option.value,
        label: option.label,
        icon: option.icon,
        disabled: isWorkspaceOff(option),
        note: isWorkspaceOff(option) ? offReasonOf(option) : option.note,
    };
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

function createLocalProject(): void {
    if (chosenLocalStart.value === undefined) return;

    const next = window.location.pathname + window.location.search;

    router.post(
        chosenLocalStart.value.createHref,
        { next, startsChat: true },
        { only: ["form"], preserveState: true, preserveScroll: true, onSuccess: () => (isAwaitingChat.value = true) },
    );
}

function cancelConnecting(): void {
    if (connecting.value === undefined) return;

    isCancelling.value = true;
    isAwaitingChat.value = false;
    values.project = "";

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
    if (chosenLocalStart.value) {
        createLocalProject();

        return;
    }

    values
        .transform((data) => ({ ...data, label: data.label === "" ? props.form.namePlaceholder : data.label }))
        .post(props.form.url);
}
</script>

<template>
    <div class="flex h-full min-h-0 overflow-y-auto px-4 py-6" data-new-chat-page>
        <section
            class="m-auto flex w-full max-w-125 flex-col gap-3"
            aria-labelledby="new-chat-title"
            data-new-chat-form
        >
            <h1 id="new-chat-title" class="m-0 text-title font-medium text-text">{{ form.title }}</h1>
            <template v-if="shownStart">
                <LocalProjectConnecting :start="shownStart" :is-cancelling="isCancelling" @cancel="cancelConnecting" />
            </template>
            <form v-show="!shownStart" class="flex flex-col" @submit.prevent="start">
                <div class="divide-y divide-border">
                    <Field
                        v-show="!chosenLocalStart"
                        id="new-chat-name"
                        v-slot="{ id }"
                        inline
                        :label="form.nameLabel"
                        class="py-2.5"
                        data-new-chat-row="name"
                    >
                        <Input
                            :id="id"
                            v-model="values.label"
                            class="flex-1 border-transparent hover:border-border"
                            :maxlength="120"
                            :placeholder="form.namePlaceholder"
                            :disabled="values.processing"
                            autofocus
                            data-new-chat-title
                        />
                    </Field>
                    <SettingItem
                        v-show="!chosenLocalStart"
                        v-slot="{ titleId }"
                        compact
                        width="medium"
                        :title="form.profileLabel"
                        class="py-2.5"
                        data-new-chat-row="profile"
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
                    <SettingItem
                        v-slot="{ titleId }"
                        compact
                        width="medium"
                        :title="form.projectLabel"
                        class="py-2.5"
                        data-new-chat-row="project"
                    >
                        <Select
                            v-model="values.project"
                            :options="projectOptions"
                            :placeholder="form.noProjectLabel"
                            :disabled="values.processing"
                            :aria-labelledby="titleId"
                            data-new-chat-project
                        />
                    </SettingItem>
                    <SettingItem
                        v-show="values.project && !startsElsewhere"
                        v-slot="{ titleId }"
                        compact
                        width="medium"
                        :title="form.folderLabel"
                        class="py-2.5"
                        data-new-chat-row="folder"
                    >
                        <Select
                            v-model="values.folder"
                            :options="workspaceOptions"
                            :disabled="values.processing"
                            :aria-labelledby="titleId"
                            hides-line
                            data-new-chat-folder
                        />
                    </SettingItem>
                    <NewChatAgent
                        v-show="!startsElsewhere"
                        v-model:account="values.account"
                        v-model:model="values.model"
                        v-model:effort="values.effort"
                        :form="form"
                        :disabled="values.processing"
                    />
                </div>
                <template v-if="refusal">
                    <FieldNote tone="error" class="flex items-center gap-1.5" role="alert" data-new-chat-refusal>
                        <Icon name="alert" :size="14" />
                        {{ refusal }}
                    </FieldNote>
                </template>
                <template v-if="startCommand">
                    <div class="mt-4 flex flex-col gap-2" data-new-chat-start-command>
                        <p class="m-0 text-small text-text-2">{{ form.startCommandLine }}</p>
                        <TerminalCommand
                            :command="startCommand"
                            :copy-label="translate('core.frontend.display.copyable_text.copy')"
                            :copied-label="translate('core.frontend.display.copyable_text.copied')"
                        />
                    </div>
                </template>
                <template v-else>
                    <div class="mt-4 flex" data-new-chat-actions>
                        <PrimaryButton
                            type="submit"
                            :pending="values.processing"
                            :disabled="form.accounts.length === 0 && !chosenLocalStart"
                            data-new-chat-start
                        >
                            {{ chosenLocalStart?.startLabel ?? form.startLabel }}
                        </PrimaryButton>
                    </div>
                </template>
            </form>
        </section>
    </div>
</template>
