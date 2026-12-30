<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import { reloadProps } from "@shared/partialReloads";
import type { CreationOptionData } from "@generated/types/core";
import type { LocalChatStartData } from "@generated/types/projects";

/** The menu option and panel for opening a chat from a folder on this machine. */

// ----------[ Setup ]----------

const props = defineProps<{
    section: LocalChatStartData;
    /** Asks for the command as it appears, without the menu that offers it. */
    atOnce?: boolean;
    line?: string;
}>();

defineSlots<{
    default(props: { option?: CreationOptionData; choose: () => void }): unknown;
    notice(): unknown;
}>();

const KEEPS_PAGE = { only: ["startSection", "projectOptions"], preserveState: true, preserveScroll: true };

// ----------[ State ]----------

const isAwaitingChat = ref(isConnecting());
const creation = useForm({});
const cancellation = useForm({});

// ----------[ Computed ]----------

const showsPanel = computed(() => isAwaitingChat.value || isConnecting());

// ----------[ Watchers ]----------

watch(
    () => props.section.startedChatHref,
    (href) => {
        if (href && isAwaitingChat.value) router.visit(href);
    },
    { immediate: true },
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (!props.atOnce) return;

    if (props.section.command || props.section.renewal) isAwaitingChat.value = true;
    else if (props.section.option) connect();
});

// ----------[ Methods ]----------

function isConnecting(): boolean {
    return props.section.isConnecting && Boolean(props.section.command || props.section.renewal);
}

function connect(): void {
    creation
        .transform(() => ({ next: props.section.connectingHref }))
        .post(props.section.createHref, { ...KEEPS_PAGE, onSuccess: () => (isAwaitingChat.value = true) });
}

function cancel(): void {
    if (!isConnecting()) return;

    isAwaitingChat.value = false;
    cancellation.delete(props.section.cancelHref, KEEPS_PAGE);
}

function readAgain(): void {
    reloadProps({ only: ["startSection", "projectOptions"] });
}
</script>

<template>
    <slot :option="section.option ?? undefined" :choose="connect" />
    <template v-if="showsPanel">
        <div class="flex flex-col gap-4" data-new-chat-connecting>
            <template v-if="!atOnce">
                <h2 class="m-0 text-body font-medium text-text">{{ section.words.title }}</h2>
            </template>
            <template v-if="section.command && section.expiresAt">
                <WaitingCommand
                    :line="line ?? section.words.command"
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
            <template v-if="!atOnce && (section.command || section.renewal)">
                <div class="flex">
                    <GhostButton :pending="cancellation.processing" data-new-chat-cancel @click="cancel">
                        {{ section.words.cancel }}
                    </GhostButton>
                </div>
            </template>
        </div>
    </template>
    <template v-else><slot name="notice" /></template>
</template>
