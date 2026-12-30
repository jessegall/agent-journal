<script setup lang="ts">
import { computed, defineComponent, ref, watch } from "vue";
import { pageComponent } from "@layouts/pageComponents";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ChatNewPage } from "@generated/types/chat";
import NewChatComposer from "../../components/form/NewChatComposer.vue";
import AgentMenu from "../../components/menu/AgentMenu.vue";
import MachineMenu from "../../components/menu/MachineMenu.vue";
import ProjectMenu from "../../components/menu/ProjectMenu.vue";
import { useNewChat } from "../../composables/useNewChat";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import NewChatEntries from "./partials/NewChatEntries.vue";
import NewChatLine from "./partials/NewChatLine.vue";
import NewChatRepository from "./partials/NewChatRepository.vue";
import NewChatTerminal from "./partials/NewChatTerminal.vue";
import NewChatWhere from "./partials/NewChatWhere.vue";

/**
 * A new chat: first where it works, your own terminal or elsewhere. Elsewhere is one field for its first message, with
 * where it works and what it runs on inside it; it opens with what your newest chat used.
 */

// ----------[ Setup ]----------

const props =
    defineProps<
        Pick<ChatNewPage, "layout" | "panel" | "form" | "projectOptions" | "startSection" | "machineOptions">
    >();

defineOptions({
    inheritAttrs: false,
});

const CHAT_FIELDS = defineComponent({
    inheritAttrs: false,
    setup:
        (_, { slots }) =>
        () => [slots.default?.({}), slots.notice?.()],
});

// ----------[ Composables ]----------

const dialog = useDialog();
const chat = useNewChat(() => ({ ...props.form, ...props.projectOptions, machines: props.machineOptions }));
const { values, account, project, repository, refusal, isAwaitingProject } = chat;

// ----------[ State ]----------

const isDrafted = values.body !== "" || values.files.length > 0;
const where = ref<"asked" | "terminal" | "box">(props.form.asksWhere && !isDrafted ? "asked" : "box");

// ----------[ Watchers ]----------

watch(
    () => values.files.length,
    (count) => {
        if (count > 0) where.value = "box";
    },
);

// ----------[ Computed ]----------

const startFields = computed(() => (props.startSection ? pageComponent(props.startSection.component) : CHAT_FIELDS));

const startCommand = computed(() => project.value?.startCommand ?? null);
const isUnavailable = computed(() => project.value?.option.isUnavailable ?? false);
const isSendable = computed(() => props.form.accounts.length > 0 && !isUnavailable.value && !startCommand.value);

const line = computed<{ text: string; action?: string; command?: string; isRefusal?: boolean } | null>(() => {
    if (props.form.accounts.length === 0) {
        const text = translate("chat.frontend.new_chat.no_account");

        return { text, action: translate("chat.frontend.agent_menu.add_account") };
    }

    if (isUnavailable.value) return { text: project.value?.option.note ?? "" };

    if (startCommand.value) {
        return { text: translate("chat.frontend.new_chat.start_command"), command: startCommand.value };
    }

    return refusal.value ? { text: refusal.value, isRefusal: true } : null;
});

// ----------[ Methods ]----------

function addAccount(): void {
    dialog.open(props.form.accountDialog);
}
</script>

<template>
    <ChatPageLayout :layout="layout" :panel="panel">
        <div
            class="mx-auto mt-[26vh] mb-6 flex min-h-0 w-[calc(100%_-_2rem)] max-w-162 flex-1 flex-col gap-3 overflow-y-auto max-[760px]:my-2 max-[760px]:w-[calc(100%_-_1rem)] max-[760px]:justify-end"
            data-new-chat-page
        >
            <template v-if="where === 'asked'">
                <NewChatWhere
                    :terminals="form.terminals"
                    @terminal="where = 'terminal'"
                    @elsewhere="where = 'box'"
                />
            </template>
            <template v-if="where === 'terminal'">
                <NewChatTerminal
                    :projects="projectOptions.projects"
                    :terminals="form.terminals"
                    :chosen="values.project"
                    @choose="chat.chooseProject"
                    @adding="isAwaitingProject = true"
                    @elsewhere="where = 'box'"
                >
                    <template #link="{ line: linkLine }">
                        <component :is="startFields" :section="startSection" at-once :line="linkLine" />
                    </template>
                </NewChatTerminal>
            </template>
            <component :is="startFields" v-if="where === 'box'" :section="startSection">
                <template #default="{ option, choose }">
                    <NewChatComposer
                        v-model:body="values.body"
                        v-model:files="values.files"
                        data-draft-kept
                        :is-sending="values.processing"
                        :is-sendable="isSendable"
                        @send="chat.send"
                    >
                        <ProjectMenu
                            :projects="projectOptions.projects"
                            :extra="option"
                            :chosen="values.project"
                            :folder="values.folder"
                            :disabled="values.processing"
                            @choose="chat.chooseProject"
                            @choose-folder="values.folder = $event"
                            @adding="isAwaitingProject = true"
                            @choose-extra="choose"
                        />
                        <AgentMenu
                            :accounts="form.accounts"
                            :chosen="values"
                            :choices="form.choices"
                            :chosen-options="values.choices"
                            :disabled="values.processing"
                            @choose-model="chat.chooseModel"
                            @choose-effort="chat.chooseEffort"
                            @choose-option="chat.chooseOption"
                            @add-account="addAccount"
                        />
                        <template v-if="machineOptions.length > 0">
                            <MachineMenu
                                :machines="machineOptions"
                                :chosen="values.machine"
                                :account="account"
                                :has-project="values.project !== ''"
                                :disabled="values.processing"
                                @choose="values.machine = $event"
                            />
                        </template>
                    </NewChatComposer>
                </template>
                <template #notice>
                    <template v-if="repository">
                        <NewChatRepository v-model="values.isRepositoryOpened" :name="repository.name" />
                    </template>
                    <template v-if="line">
                        <NewChatLine
                            :text="line.text"
                            :action="line.action"
                            :command="line.command"
                            :is-refusal="line.isRefusal"
                            @act="addAccount"
                        />
                    </template>
                </template>
            </component>
            <template v-if="form.entries.length > 0">
                <NewChatEntries :entries="form.entries" />
            </template>
        </div>
    </ChatPageLayout>
</template>
