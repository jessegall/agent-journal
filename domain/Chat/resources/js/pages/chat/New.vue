<script setup lang="ts">
import { computed, defineComponent } from "vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import { pageComponent } from "@layouts/pageComponents";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ChatNewPage } from "@generated/types/chat";
import NewChatComposer from "../../components/form/NewChatComposer.vue";
import AgentMenu from "../../components/menu/AgentMenu.vue";
import ProjectMenu from "../../components/menu/ProjectMenu.vue";
import { useNewChat } from "../../composables/useNewChat";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import NewChatEntries from "./partials/NewChatEntries.vue";
import NewChatLine from "./partials/NewChatLine.vue";
import NewChatMachine from "./partials/NewChatMachine.vue";
import NewChatRepository from "./partials/NewChatRepository.vue";

/**
 * A new chat: one field for its first message, with where it works and what it runs on inside it. It opens with what your
 * newest chat used, so you can write and send at once.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<ChatNewPage, "layout" | "panel" | "form">>();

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
const chat = useNewChat(() => props.form);
const { values, project, repository, refusal, isAwaitingProject } = chat;

// ----------[ Computed ]----------

const startSection = computed(() =>
    props.form.startSection ? pageComponent(props.form.startSection.component) : CHAT_FIELDS,
);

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
            <component :is="startSection" :section="form.startSection">
                <template #default="{ option, choose }">
                    <NewChatComposer
                        v-model:body="values.body"
                        v-model:files="values.files"
                        :is-sending="values.processing"
                        :is-sendable="isSendable"
                        @send="chat.send"
                    >
                        <ProjectMenu
                            :projects="form.projects"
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
                        <NewChatMachine
                            v-if="form.machines.length && values.project && values.isRepositoryOpened && isSendable"
                            v-model="values.machine"
                            :machines="form.machines"
                            :disabled="values.processing"
                        />
                    </NewChatComposer>
                </template>
                <template #notice>
                    <template v-if="repository">
                        <NewChatRepository v-model="values.isRepositoryOpened" :name="repository.name" />
                    </template>
                    <template v-if="line">
                        <div class="flex flex-col gap-2">
                            <NewChatLine
                                :text="line.text"
                                :action="line.action"
                                :is-refusal="line.isRefusal"
                                @act="addAccount"
                            />
                            <template v-if="line.command">
                                <TerminalCommand :command="line.command" />
                            </template>
                        </div>
                    </template>
                </template>
            </component>
            <template v-if="form.entries.length > 0">
                <NewChatEntries :entries="form.entries" />
            </template>
        </div>
    </ChatPageLayout>
</template>
