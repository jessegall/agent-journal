<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Chip from "@components/display/Chip.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import Icon from "@components/icon/Icon.vue";
import { router, usePage } from "@inertiajs/vue3";
import type { ScriptEditorChatData } from "@generated/types/chat";
import { keyedPost } from "@shared/keyedPost";
import { computed, onMounted, ref } from "vue";
import ChatPane from "../pages/chat/ChatPane.vue";

const props = defineProps<{ workingVersion: number; texts: Record<string, string>; hasTests: boolean }>();
const emit = defineEmits<{ showTests: [] }>();
const page = usePage<{ editorConversation?: ScriptEditorChatData }>();
const editor = computed(() => page.props.editorConversation);
const isSubmitting = ref(false);
const readFailed = ref(false);
const notice = ref("");
const agent = computed(() => editor.value?.chat?.agents.find(({ id }) => id === editor.value?.chat?.selectedAgentId));
const capabilities = computed(() => [
    props.texts.chatReads, props.texts.chatWrites, props.texts.chatChecks, props.texts.chatTests, props.texts.chatSaves,
]);

function load(): void {
    readFailed.value = false;
    router.reload({
        only: ["editorConversation"],
        preserveErrors: true,
        onHttpException: failedRead,
        onNetworkError: failedRead,
    });
}

function failedRead(): false {
    readFailed.value = true;
    return false;
}

onMounted(load);

function change(address: string): void {
    notice.value = "";
    isSubmitting.value = true;
    keyedPost(address, {}, crypto.randomUUID(), {
        onRefused: (reason) => (notice.value = reason ?? props.texts.chatRefused),
        onUncertain: () => (notice.value = props.texts.noAnswer),
        onFinish: () => (isSubmitting.value = false),
    }, ["editorConversation"]);
}

function loadDock(token: string): void {
    router.reload({ only: ["editorConversation"], data: { dock: token }, preserveErrors: true });
}
</script>

<template>
    <div v-if="editor" class="flex min-h-full flex-col">
        <StatusBanner v-if="notice" :title="notice" tone="danger" class="mx-4 mb-2" />
        <template v-if="editor.chat">
            <header class="flex flex-wrap items-center gap-2 border-b border-line px-4 pb-2.5">
                <div class="mr-auto flex min-w-0 flex-col">
                    <h2 class="text-body font-semibold">{{ texts.chatAgent }}</h2>
                    <StateBadge v-if="agent" :label="agent.status.label" :tone="agent.status.sessionStatus === 'working' ? 'busy' : 'quiet'" />
                </div>
                <Button v-if="editor.replaceAddress" size="sm" variant="bordered" :disabled="isSubmitting" @click="change(editor.replaceAddress)">
                    {{ texts.chatNew }}
                </Button>
                <Button v-if="editor.removeAddress" size="sm" variant="bordered" :disabled="isSubmitting" @click="change(editor.removeAddress)">
                    {{ texts.chatRemove }}
                </Button>
            </header>
            <StatusBanner v-if="editor.isStopped" :title="texts.chatStopped" :detail="texts.chatWake" class="m-4" />
            <ChatPane
                :chat="editor.chat"
                :load-more="loadDock"
                protected-prop="editorConversation"
                :editor-working-version="workingVersion"
                :editor-placement="editor.placement ?? undefined"
            />
            <div v-if="hasTests" class="flex justify-end border-t border-line px-4 py-2">
                <Button size="sm" variant="bordered" @click="emit('showTests')">{{ texts.chatTestResults }}</Button>
            </div>
        </template>
        <section v-else class="space-y-2 px-4 pb-4">
            <h2 class="text-body font-semibold">{{ texts.chatTitle }}</h2>
            <p class="text-small text-text-3">{{ texts.chatDetail }}</p>
            <SettingGroup :label="texts.chatAgent">
                <div class="space-y-2 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-field font-semibold">{{ texts.chatAgent }}</p>
                        <Chip><code>{{ texts.chatProfile }}</code></Chip>
                    </div>
                    <p class="text-small text-text-2">{{ texts.chatKnowledge }}</p>
                    <ul class="space-y-1 text-small">
                        <li v-for="capability in capabilities" :key="capability" class="flex items-start gap-2">
                            <Icon name="tick" :size="13" class="text-tone-good" /> {{ capability }}
                        </li>
                        <li class="flex items-start gap-2 text-text-3">
                            <Icon name="lock" :size="13" /> {{ texts.chatLimits }}
                        </li>
                    </ul>
                </div>
            </SettingGroup>
            <div class="flex justify-end">
                <Button variant="primary" :pending="isSubmitting" @click="change(editor.startAddress)">{{ texts.chatStart }}</Button>
            </div>
        </section>
    </div>
    <StatusBanner v-else-if="readFailed" :title="texts.chatReadFailed" tone="danger" class="mx-4">
        <template #actions><Button size="sm" variant="bordered" @click="load">{{ texts.retry }}</Button></template>
    </StatusBanner>
    <SkeletonLines v-else :count="4" :label="texts.chatLoading" />
</template>
