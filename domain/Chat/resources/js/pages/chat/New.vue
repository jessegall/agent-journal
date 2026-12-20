<script setup lang="ts">
import { computed } from "vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ChatNewPage } from "@generated/types/chat";
import NewChatComposer from "../../components/form/NewChatComposer.vue";
import AgentMenu from "../../components/menu/AgentMenu.vue";
import ProjectMenu from "../../components/menu/ProjectMenu.vue";
import { useLocalProjectStart } from "../../composables/useLocalProjectStart";
import { useNewChat } from "../../composables/useNewChat";
import ChatPageLayout from "../../layouts/ChatPageLayout.vue";
import LocalProjectConnecting from "./partials/LocalProjectConnecting.vue";
import NewChatLine from "./partials/NewChatLine.vue";

/**
 * A new chat: one field for its first message, with where it works and what it runs on inside it. It opens with what your
 * newest chat used, so you can write and send at once.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<Pick<ChatNewPage, "layout" | "form">>>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const dialog = useDialog();
const chat = useNewChat(() => props.form);
const local = useLocalProjectStart(() => props.form);
const { values, project, refusal, isAwaitingProject } = chat;
const { shownStart, cancellation } = local;

// ----------[ Computed ]----------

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
    <ChatPageLayout :layout="layout">
        <div
            class="mx-auto flex min-h-0 w-full max-w-170 flex-1 flex-col gap-3 overflow-y-auto px-4 pt-[26vh] pb-6 max-[760px]:justify-end max-[760px]:px-2 max-[760px]:pt-2 max-[760px]:pb-2"
            data-new-chat-page
        >
            <NewChatComposer
                v-model:body="values.body"
                v-model:files="values.files"
                :is-sending="values.processing"
                :is-sendable="isSendable"
                @send="chat.send"
            >
                <ProjectMenu
                    :projects="form.projects"
                    :local-starts="form.localStarts"
                    :chosen="values.project"
                    :folder="values.folder"
                    :disabled="values.processing"
                    @choose="chat.chooseProject"
                    @choose-folder="values.folder = $event"
                    @adding="isAwaitingProject = true"
                    @connect="local.connect"
                />
                <AgentMenu
                    :accounts="form.accounts"
                    :chosen="values"
                    :profiles="form.profiles"
                    :profile="values.profile"
                    :disabled="values.processing"
                    @choose-model="chat.chooseModel"
                    @choose-effort="chat.chooseEffort"
                    @choose-profile="chat.chooseProfile"
                    @add-account="addAccount"
                />
            </NewChatComposer>
            <template v-if="shownStart">
                <LocalProjectConnecting
                    :start="shownStart"
                    :is-cancelling="cancellation.processing"
                    @cancel="local.cancel"
                />
            </template>
            <template v-else-if="line">
                <div class="flex flex-col gap-2">
                    <NewChatLine
                        :text="line.text"
                        :action="line.action"
                        :is-refusal="line.isRefusal"
                        @act="addAccount"
                    />
                    <template v-if="line.command">
                        <TerminalCommand
                            :command="line.command"
                            :copy-label="translate('core.frontend.display.copyable_text.copy')"
                            :copied-label="translate('core.frontend.display.copyable_text.copied')"
                        />
                    </template>
                </div>
            </template>
        </div>
    </ChatPageLayout>
</template>
