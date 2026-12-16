<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import SettingItem from "@components/display/SettingItem.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import NewChatAgent from "./partials/NewChatAgent.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { ChatNewPage } from "@generated/types/chat";

/**
 * The page that starts a new chat, as the design draws it: its name, the profile and project it starts from, and the
 * agent card with the account, model and effort, then Start chat.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ChatNewPage>>();

const FIRST_ACCOUNT = props.form.accounts[0];

// ----------[ State ]----------

const values = useForm({
    label: "",
    profile: props.form.defaultProfile ?? "",
    project: props.form.defaultProject ?? "",
    folder: "project-folder",
    account: FIRST_ACCOUNT?.id ?? "",
    model: FIRST_ACCOUNT?.models[0] ?? "",
    effort: FIRST_ACCOUNT?.efforts[0] ?? "",
});

// ----------[ Computed ]----------

const profileOptions = computed(() => [
    { value: "", label: props.form.noProfileLabel },
    ...props.form.profiles.map((choice) => ({ value: choice.value, label: choice.label })),
]);

const projectOptions = computed(() =>
    props.form.projects.map((choice) => ({
        value: choice.value,
        label: choice.label,
        disabled: choice.isUnavailable,
        note: choice.note,
        href: choice.href,
    })),
);

const refusal = computed(() => Object.values(values.errors)[0]);
const isBusyFolder = computed(() => props.form.busyProjects.includes(values.project));

// ----------[ Watchers ]----------

watch(isBusyFolder, chooseCopyForBusyFolder);

// ----------[ Lifecycle ]----------

chooseProfile(values.profile);

// ----------[ Methods ]----------

function chooseCopyForBusyFolder(isBusy: boolean): void {
    if (isBusy) values.folder = "separate-copy";
}

function chooseProfile(value: string | null): void {
    values.profile = value ?? "";
    const chosen = props.form.profiles.find((choice) => choice.value === value);
    const account = props.form.accounts.find((choice) => choice.id === values.account);

    if (chosen === undefined || account === undefined) return;

    if (account.models.includes(chosen.model)) values.model = chosen.model;

    if (account.efforts.includes(chosen.effort)) values.effort = chosen.effort;
}

function start(): void {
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
            <form class="flex flex-col" @submit.prevent="start">
                <div class="divide-y divide-border">
                    <Field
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
                        v-if="values.project"
                        v-slot="{ titleId }"
                        compact
                        width="medium"
                        :title="form.folderLabel"
                        class="py-2.5"
                        data-new-chat-row="folder"
                    >
                        <Select
                            v-model="values.folder"
                            :options="form.folderOptions"
                            :disabled="values.processing"
                            :aria-labelledby="titleId"
                            data-new-chat-folder
                        />
                        <FieldNote v-if="isBusyFolder" tone="hint" data-new-chat-busy-folder>
                            {{ form.busyFolderNote }}
                        </FieldNote>
                    </SettingItem>
                    <NewChatAgent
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
                <div class="mt-4 flex" data-new-chat-actions>
                    <PrimaryButton
                        type="submit"
                        :pending="values.processing"
                        :disabled="form.accounts.length === 0"
                        data-new-chat-start
                    >
                        {{ form.startLabel }}
                    </PrimaryButton>
                </div>
            </form>
        </section>
    </div>
</template>
