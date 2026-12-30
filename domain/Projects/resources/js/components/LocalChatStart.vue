<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { onMounted, ref, watch } from "vue";
import { useWaitingPage } from "@domain/chat/exports/useWaitingPage";
import PageActionButton from "@components/button/PageActionButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import { reloadProps } from "@shared/partialReloads";
import type { LocalChatStartData } from "@generated/types/projects";

/** Shows the command that links a folder on the user's machine and opens a chat in it, and goes to that chat. */

// ----------[ Setup ]----------

const props = defineProps<{
    section: LocalChatStartData;
    line: string;
}>();

const KEEPS_PAGE = { only: ["startSection", "projectOptions"], preserveState: true, preserveScroll: true };

// ----------[ State ]----------

const isAwaitingChat = ref(false);
const creation = useForm({});

// ----------[ Watchers ]----------

watch(
    () => (isAwaitingChat.value ? props.section.startedChatHref : null),
    (href) => {
        if (href) router.visit(href);
    },
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.section.command || props.section.renewal) isAwaitingChat.value = true;
    else if (props.section.canConnect) connect();
});

useWaitingPage(() =>
    isAwaitingChat.value && props.section.command ? { project: "", until: props.section.expiresAt } : null,
);

// ----------[ Methods ]----------

function connect(): void {
    creation
        .transform(() => ({ next: props.section.connectingHref }))
        .post(props.section.createHref, { ...KEEPS_PAGE, onSuccess: () => (isAwaitingChat.value = true) });
}

function readAgain(): void {
    reloadProps({ only: ["startSection", "projectOptions"] });
}
</script>

<template>
    <template v-if="isAwaitingChat">
        <div class="flex flex-col gap-4" data-new-chat-connecting>
            <template v-if="section.command && section.expiresAt">
                <WaitingCommand
                    :line="line"
                    :command="section.command"
                    :waiting-label="section.words.waiting"
                    :expires-label="section.words.expires"
                    :expires-at="section.expiresAt"
                    @expire="readAgain"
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
