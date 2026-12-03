<script setup lang="ts">
import Button from "@components/button/Button.vue";
import { router, usePage } from "@inertiajs/vue3";
import type { ScriptEditorChatData } from "@generated/types/chat";
import { keyedPost } from "@shared/keyedPost";
import { computed, onMounted, ref } from "vue";
import ChatPane from "../pages/chat/partials/ChatPane.vue";

defineProps<{ workingVersion: number }>();

const page = usePage<{ editorConversation?: ScriptEditorChatData }>();
const editor = computed(() => page.props.editorConversation);
const isWorking = ref(false);
const notice = ref("");

onMounted(() => router.reload({ only: ["editorConversation"], preserveErrors: true }));

function change(address: string): void {
    notice.value = "";
    isWorking.value = true;
    keyedPost(address, {}, crypto.randomUUID(), {
        onRefused: (reason) => (notice.value = reason ?? "The chat could not be changed."),
        onUncertain: () => (notice.value = "The journal did not answer."),
        onFinish: () => (isWorking.value = false),
    }, ["editorConversation"]);
}

function loadDock(token: string): void {
    router.reload({ only: ["editorConversation"], data: { dock: token }, preserveErrors: true });
}
</script>

<template>
    <div v-if="editor" class="flex flex-col gap-3">
        <p v-if="notice" role="status">{{ notice }}</p>
        <template v-if="editor.chat">
            <div class="flex gap-2">
                <Button v-if="editor.replaceAddress" :disabled="isWorking" @click="change(editor.replaceAddress)">New chat</Button>
                <Button v-if="editor.removeAddress" :disabled="isWorking" @click="change(editor.removeAddress)">End and remove</Button>
            </div>
            <p v-if="editor.isStopped" role="status">Send a message to wake the script editor.</p>
            <ChatPane
                :chat="editor.chat"
                :load-more="loadDock"
                protected-prop="editorConversation"
                :editor-working-version="workingVersion"
                :editor-placement="editor.placement ?? undefined"
            />
        </template>
        <Button v-else :disabled="isWorking" @click="change(editor.startAddress)">Start script editor</Button>
    </div>
    <p v-else role="status">Loading the script editor chat…</p>
</template>
