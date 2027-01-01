<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import { useWaitingPage } from "@domain/chat/exports/useWaitingPage";
import PageActionButton from "@components/button/PageActionButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import TickedList from "@components/list/TickedList.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { useDialog } from "@shared/useDialog";
import { useHostValues } from "@shared/useHostValues";
import type { LocalChatStartData } from "@generated/types/projects";

/** Shows the command that links a folder on the user's machine and opens a chat in it, and goes to that chat. */

// ----------[ Setup ]----------

const props = defineProps<{
    section: LocalChatStartData;
    line: string;
    startsAnew?: boolean;
}>();

const KEEPS_PAGE = { only: ["startSection", "projectOptions"], preserveState: true, preserveScroll: true };

// ----------[ State ]----------

const isAwaitingChat = ref(false);
const program = ref("");
const creation = useForm({});

// ----------[ Composables ]----------

const host = useHostValues();

// ----------[ Computed ]----------

const installers = computed(() => props.section.linked?.installers ?? []);
const installer = computed(
    () => installers.value.find((candidate) => candidate.value === program.value) ?? installers.value[0],
);

// ----------[ Watchers ]----------

watch(
    () => (isAwaitingChat.value ? props.section.startedChatHref : null),
    (href) => {
        if (!href) return;
        if (props.startsAnew) useDialog().close();

        router.visit(href);
    },
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.startsAnew) connect();
    else if (props.section.command || props.section.renewal || props.section.linked) isAwaitingChat.value = true;
    else if (props.section.canConnect) connect();
});

useWaitingPage(() =>
    isAwaitingChat.value && (props.section.command || props.section.linked)
        ? { project: "", until: props.section.expiresAt }
        : null,
);

// ----------[ Methods ]----------

function connect(): void {
    creation
        .transform(() => ({ next: props.section.connectingHref }))
        .post(props.section.createHref, { ...KEEPS_PAGE, onSuccess: awaitChat });
}

/** The dialog reads itself again first, so the chat of an earlier project is not taken for this one. */
function awaitChat(): void {
    if (!props.startsAnew) isAwaitingChat.value = true;
    else readAgain(() => (isAwaitingChat.value = true));
}

function readAgain(onSuccess?: () => void): void {
    host.reload({ only: ["startSection", "projectOptions"], preserveUrl: true, preserveErrors: true, onSuccess });
}
</script>

<template>
    <template v-if="isAwaitingChat">
        <div class="flex flex-col gap-4" data-new-chat-connecting>
            <template v-if="section.linked">
                <TickedList
                    :items="[
                        { name: section.linked.name, line: section.linked.line, icon: 'laptop' },
                        {
                            name: section.linked.chatName,
                            line: section.linked.chatLine,
                            icon: 'speech',
                            isWaiting: true,
                        },
                    ]"
                    data-linked-folder
                />
                <template v-if="installer">
                    <div class="flex flex-col items-start gap-2" data-program-installer>
                        <SegmentedControl
                            :model-value="installer.value"
                            :label="section.linked.title"
                            :items="installers"
                            @update:model-value="program = String($event)"
                        />
                        <TerminalCommand class="self-stretch" :command="installer.command" />
                    </div>
                </template>
            </template>
            <template v-else-if="section.command && section.expiresAt">
                <WaitingCommand
                    :line="line"
                    :command="section.command"
                    :waiting-label="section.words.waiting"
                    :expires-label="section.words.expires"
                    :expires-at="section.expiresAt"
                    @expire="readAgain()"
                />
            </template>
            <template v-else-if="section.renewal">
                <NoticePanel :title="section.words.endedTitle" :text="section.words.endedText" data-command-ended>
                    <PageActionButton :action="section.renewal" is-primary />
                </NoticePanel>
            </template>
        </div>
    </template>
</template>
