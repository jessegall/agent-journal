<script setup lang="ts">
import { provideChatScrollScopes } from "../composables/useChatScrollScopes";
import Button from "@components/button/Button.vue";
import Chip from "@components/display/Chip.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import ChatSkeleton from "../components/chat/ChatSkeleton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import Icon from "@components/icon/Icon.vue";
import { router, usePage } from "@inertiajs/vue3";
import type { ConversationHeaderData, ScriptEditorChatData } from "@generated/types/chat";
import { useKeyedForm } from "@shared/keyedPost";
import { computed, onMounted, ref, watch } from "vue";
import { useChatWindow } from "../composables/useChatWindow";
import ChatPane from "../pages/chat/ChatPane.vue";

provideChatScrollScopes();
const props = defineProps<{
    workingVersion?: number;
    texts?: Record<string, string>;
    hasTests?: boolean;
    recordKey?: string;
}>();

// The panel's own words; the page's texts give only the shared ones, Try again and the unanswered notice.
const words = {
    title: "Write this script with the script editor agent",
    detail: "A chat of its own, just for this script. It appears only here.",
    agent: "Script editor agent",
    profile: "script-editor",
    knowledge: "Knows the keywords, hook moments, events, objects and commands for this script.",
    reads: "Reads this draft",
    writes: "Writes into this draft as changes you can undo",
    checks: "Checks the script before it answers",
    tests: "Tests against the fake driver, with results under Test",
    saves: "Saves a revision when you ask it to",
    limits: "Its tools are limited to this draft and chat.",
    start: "Start the chat",
    newChat: "New chat",
    remove: "End and remove",
    stopped: "The chat stopped",
    wake: "Send a message to wake the script editor.",
    refused: "The chat could not be changed.",
    loading: "Loading the script editor chat…",
    readFailed: "The chat could not be read",
    testResults: "See test results",
    retry: "Try again",
    noAnswer: "The journal did not answer",
};
const emit = defineEmits<{ showTests: [] }>();
// The editor chat's parts are top-level props of their own, named apart from any other chat on the page, so each is
// read again alone when only it changes.
const editorProps = {
    members: "editorMembers",
    unreadCount: "editorUnreadCount",
    runningCommand: "editorRunningCommand",
    debugLines: "editorDebugLines",
};
const page = usePage<{ scriptEditorChat?: ScriptEditorChatData | null; editorConversation?: ConversationHeaderData }>();
const loadedFor = ref<string | undefined>();
const isLoaded = computed(() => loadedFor.value === props.recordKey);
const editor = computed(() => (isLoaded.value ? page.props.scriptEditorChat : undefined));
const { chat, canShowDiagnostics, showDiagnostics } = useChatWindow(
    () => (isLoaded.value ? page.props.editorConversation : undefined),
    editorProps,
);
const edit = useKeyedForm();
const readFailed = ref(false);
const notice = ref("");
const agent = computed(() => chat.value?.selectedAgents.find(({ id }) => id === chat.value?.selectedAgentId));
const capabilities = computed(() => [words.reads, words.writes, words.checks, words.tests, words.saves]);

function load(): void {
    readFailed.value = false;
    const record = props.recordKey;
    router.reload({
        only: ["scriptEditorChat", "editorConversation", editorProps.members, editorProps.unreadCount, editorProps.runningCommand],
        preserveErrors: true,
        preserveUrl: true,
        data: { editorRecord: record },
        onSuccess: () => {
            if (record === props.recordKey) loadedFor.value = record;
        },
        onHttpException: failedRead,
        onNetworkError: failedRead,
    });
}

function failedRead(): false {
    readFailed.value = true;
    return false;
}

onMounted(load);
watch(() => props.recordKey, load);

function change(address: string): void {
    notice.value = "";
    if (edit.form.processing || edit.uncertain.value !== undefined) return;
    edit.send(
        address,
        {},
        {
            onRefused: (reason) => (notice.value = reason ?? words.refused),
            onUncertain: () => (notice.value = props.texts?.noAnswer ?? words.noAnswer),
            onAccepted: () => {
                notice.value = "";
                load();
            },
        },
        ["scriptEditorChat"],
    );
}

</script>

<template>
    <template v-if="editor">
        <div class="flex min-h-full flex-col">
            <Button v-if="edit.uncertain.value" size="sm" :pending="edit.checkingReceipt.value" @click="edit.retry">
                Check agent change
            </Button>
            <template v-if="notice || edit.form.errors.command">
                <StatusBanner :title="edit.form.errors.command ?? notice" tone="danger" class="mx-4 mb-2" />
            </template>
            <template v-if="editor.position && chat">
                <header class="flex flex-wrap items-center gap-2 border-b border-line px-4 pb-2.5">
                    <div class="mr-auto flex min-w-0 flex-col">
                        <h2 class="text-body font-semibold">{{ words.agent }}</h2>
                        <template v-if="agent">
                            <StateBadge
                                :label="agent.status.label"
                                :tone="agent.status.sessionStatus === 'working' ? 'busy' : 'quiet'"
                            />
                        </template>
                    </div>
                    <template v-if="editor.replaceAddress">
                        <Button
                            size="sm"
                            variant="bordered"
                            :disabled="edit.form.processing || !!edit.uncertain.value"
                            @click="change(editor.replaceAddress)"
                        >
                            {{ words.newChat }}
                        </Button>
                    </template>
                    <template v-if="editor.removeAddress">
                        <Button
                            size="sm"
                            variant="bordered"
                            :disabled="edit.form.processing || !!edit.uncertain.value"
                            @click="change(editor.removeAddress)"
                        >
                            {{ words.remove }}
                        </Button>
                    </template>
                </header>
                <template v-if="editor.isStopped">
                    <StatusBanner :title="words.stopped" :detail="words.wake" class="m-4" />
                </template>
                <ChatPane
                    :chat="chat"
                    protected-prop="scriptEditorChat"
                    :unread-prop="editorProps.unreadCount"
                    timeline-slot="editor"
                    :messages-changed-on="editor"
                    :editor-working-version="workingVersion"
                    :editor-placement="editor.position"
                    :editor-record="recordKey"
                />
                <template v-if="canShowDiagnostics">
                    <div class="flex justify-center py-1">
                        <Button variant="bordered" size="small" data-show-diagnostics @click="showDiagnostics">
                            Show diagnostics
                        </Button>
                    </div>
                </template>
                <template v-if="hasTests">
                    <div class="flex justify-end border-t border-line px-4 py-2">
                        <Button size="sm" variant="bordered" @click="emit('showTests')">{{ words.testResults }}</Button>
                    </div>
                </template>
            </template>
            <template v-else>
                <section class="space-y-2 px-4 pb-4">
                    <h2 class="text-body font-semibold">{{ words.title }}</h2>
                    <p class="text-small text-text-3">{{ words.detail }}</p>
                    <SettingGroup :label="words.agent">
                        <div class="space-y-2 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-field font-semibold">{{ words.agent }}</p>
                                <Chip
                                    ><code>{{ words.profile }}</code></Chip
                                >
                            </div>
                            <p class="text-small text-text-2">{{ words.knowledge }}</p>
                            <ul class="space-y-1 text-small">
                                <template v-for="capability in capabilities" :key="capability">
                                    <li class="flex items-start gap-2">
                                        <Icon name="tick" :size="13" class="text-tone-good" /> {{ capability }}
                                    </li>
                                </template>
                                <li class="flex items-start gap-2 text-text-3">
                                    <Icon name="lock" :size="13" /> {{ words.limits }}
                                </li>
                            </ul>
                        </div>
                    </SettingGroup>
                    <div class="flex justify-end">
                        <Button variant="primary" :pending="edit.form.processing || !!edit.uncertain.value" @click="change(editor.startAddress)">{{
                            words.start
                        }}</Button>
                    </div>
                </section>
            </template>
        </div>
    </template>
    <template v-else-if="readFailed || editor === null">
        <StatusBanner :title="words.readFailed" tone="danger" class="mx-4">
            <template #actions
                ><Button size="sm" variant="bordered" @click="load">{{ texts?.retry ?? words.retry }}</Button></template
            >
        </StatusBanner>
    </template>
    <template v-else>
        <div class="flex min-h-full flex-col">
            <div class="flex flex-wrap items-center gap-2 border-b border-line px-4 pb-2.5">
                <div class="mr-auto space-y-1.5">
                    <SkeletonBar height="item" width="74px" />
                    <SkeletonBar height="argument" width="44px" />
                </div>
                <SkeletonBar height="tall" width="56px" />
            </div>
            <ChatSkeleton :label="words.loading" class="px-[clamp(16px,4%,24px)]" />
        </div>
    </template>
</template>
