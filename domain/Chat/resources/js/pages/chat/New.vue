<script setup lang="ts">
import { computed, onBeforeMount, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import WhereCards from "@components/list/WhereCards.vue";
import Icon from "@components/icon/Icon.vue";
import { pageComponent } from "@layouts/pageComponents";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ChatNewPage } from "@generated/types/chat";
import type { PageActionData } from "@generated/types/core";
import NewChatComposer from "../../components/form/NewChatComposer.vue";
import AgentMenu from "../../components/menu/AgentMenu.vue";
import MachineMenu from "../../components/menu/MachineMenu.vue";
import ProjectMenu from "../../components/menu/ProjectMenu.vue";
import { useNewChat } from "../../composables/useNewChat";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import NewChatEntries from "./partials/NewChatEntries.vue";
import NewChatLine from "./partials/NewChatLine.vue";
import NewChatMachine, { type MachineWriting } from "./partials/NewChatMachine.vue";
import NewChatRepository from "./partials/NewChatRepository.vue";

/**
 * A new chat: first where it works, your own machine or elsewhere. Elsewhere is one field for its first message, with
 * where it works and what it runs on inside it; it opens with what your newest chat used.
 */

// ----------[ Setup ]----------

const props =
    defineProps<
        Pick<
            ChatNewPage,
            | "layout"
            | "panel"
            | "form"
            | "accountOptions"
            | "machineAccountOptions"
            | "choiceOptions"
            | "projectOptions"
            | "startSection"
            | "machineOptions"
            | "folderOptions"
        >
    >();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const writing = ref<MachineWriting | null>(null);
const where = ref<"asked" | "machine" | "box">("asked");

// ----------[ Composables ]----------

const dialog = useDialog();

const chat = useNewChat(
    () => ({
        ...props.form,
        ...props.projectOptions,
        accounts: props.accountOptions,
        machineAccounts: props.machineAccountOptions,
        choices: props.choiceOptions,
        machines: props.machineOptions,
    }),
    () => where.value === "machine",
);

const { values, accounts, account, project, repository, refusal, isAwaitingProject } = chat;

// ----------[ Computed ]----------

const terminalStart = computed(() => props.startSection && pageComponent(props.startSection.component));

const offersMachine = computed(
    () =>
        props.form.offersLink ||
        props.folderOptions.length > 0 ||
        props.projectOptions.projects.some((candidate) => candidate.terminalCommand),
);

const startCommand = computed(() => project.value?.startCommand ?? null);
const isUnavailable = computed(() => project.value?.option.isUnavailable ?? false);

const isUnasked = computed(
    () => writing.value?.folder.skipsPermissionsWith.includes(account.value?.driver ?? "") ?? false,
);

const isSendable = computed(
    () => accounts.value.length > 0 && (where.value === "machine" || (!isUnavailable.value && !startCommand.value)),
);

const line = computed<{
    text: string;
    action?: string;
    command?: string;
    retry?: PageActionData | null;
    isRefusal?: boolean;
} | null>(() => {
    if (accounts.value.length === 0) {
        const text = translate("chat.frontend.new_chat.no_account");

        return { text, action: translate("chat.frontend.agent_menu.add_account") };
    }

    if (where.value === "machine" && !refusal.value) return writing.value?.offline ?? null;

    if (isUnavailable.value) return { text: project.value?.option.note ?? "", retry: project.value?.retry };

    if (startCommand.value) {
        return { text: translate("chat.frontend.new_chat.start_command"), command: startCommand.value };
    }

    return refusal.value ? { text: refusal.value, isRefusal: true } : null;
});

// ----------[ Watchers ]----------

watch(
    () => values.files.length,
    (count) => {
        if (count > 0) where.value = "box";
    },
);

// ----------[ Lifecycle ]----------

onBeforeMount(() => (where.value = openingPlace()));

// ----------[ Methods ]----------

function openingPlace(): "asked" | "machine" | "box" {
    if (values.body !== "" || values.files.length > 0) return "box";

    if (props.startSection?.isConnecting) return "machine";

    return props.form.asksWhere ? "asked" : "box";
}

function addAccount(): void {
    dialog.open(props.form.accountDialog);
}
</script>

<template>
    <ChatPageLayout :layout="layout" :panel="panel">
        <div
            class="mx-auto mt-[26vh] mb-6 flex min-h-0 w-[calc(100%_-_2rem)] max-w-162 flex-1 flex-col gap-3 overflow-y-auto max-[760px]:my-2 max-[760px]:w-[calc(100%_-_1rem)] max-[760px]:justify-end"
            scroll-region
            data-new-chat-page
        >
            <template v-if="where === 'asked'">
                <h2 class="px-1 text-field font-semibold text-text">{{ translate("chat.frontend.new_chat.where") }}</h2>
                <WhereCards
                    :terminals="form.terminals"
                    :card="form.elsewhere"
                    @terminal="where = 'machine'"
                    @elsewhere="where = 'box'"
                />
            </template>
            <template v-if="offersMachine && where !== 'asked'">
                <GhostButton class="self-start" size="small" data-where-back @click="where = 'asked'">
                    <Icon name="back" :size="14" />
                    {{ translate("core.frontend.words.back") }}
                </GhostButton>
            </template>
            <template v-if="where === 'machine'">
                <NewChatMachine
                    v-model:writing="writing"
                    :folders="folderOptions"
                    :terminals="form.terminals"
                    :offers-link="form.offersLink"
                >
                    <template #link="{ line: linkLine }">
                        <template v-if="terminalStart">
                            <component :is="terminalStart" :section="startSection" :line="linkLine" />
                        </template>
                    </template>
                </NewChatMachine>
            </template>
            <template v-if="where === 'box' || (where === 'machine' && writing)">
                <NewChatComposer
                    v-model:body="values.body"
                    v-model:files="values.files"
                    data-draft-kept
                    :is-sending="values.processing"
                    :is-sendable="isSendable"
                    @send="chat.send(writing?.folder)"
                >
                    <template v-if="where === 'box'">
                        <ProjectMenu
                            :projects="projectOptions.projects"
                            :chosen="values.project"
                            :folder="values.folder"
                            :disabled="values.processing"
                            @choose="chat.chooseProject"
                            @choose-folder="values.folder = $event"
                            @adding="isAwaitingProject = true"
                        />
                    </template>
                    <AgentMenu
                        :accounts="accounts"
                        :chosen="values"
                        :choices="choiceOptions"
                        :chosen-options="values.choices"
                        :disabled="values.processing"
                        @choose-model="chat.chooseModel"
                        @choose-effort="chat.chooseEffort"
                        @choose-option="chat.chooseOption"
                        @add-account="addAccount"
                    />
                    <template v-if="where === 'box' && (machineOptions.length > 0 || form.connectMachineHref)">
                        <MachineMenu
                            :machines="machineOptions"
                            :connect-href="form.connectMachineHref"
                            :chosen="values.machine"
                            :account="account"
                            :has-project="values.project !== ''"
                            :disabled="values.processing"
                            @choose="values.machine = $event"
                        />
                    </template>
                </NewChatComposer>
                <template v-if="where === 'machine' && isUnasked">
                    <NewChatLine :text="translate('chat.frontend.new_chat.without_asking')" />
                </template>
                <template v-if="where === 'box' && repository">
                    <NewChatRepository v-model="values.isRepositoryOpened" :name="repository.name" />
                </template>
                <template v-if="line">
                    <NewChatLine
                        :text="line.text"
                        :action="line.action"
                        :command="line.command"
                        :retry="line.retry"
                        :is-refusal="line.isRefusal"
                        @act="addAccount"
                    />
                </template>
            </template>
            <template v-if="form.entries.length > 0">
                <NewChatEntries :entries="form.entries" />
            </template>
        </div>
    </ChatPageLayout>
</template>
