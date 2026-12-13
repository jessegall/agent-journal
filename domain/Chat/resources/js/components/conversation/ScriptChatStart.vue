<script setup lang="ts">
import CenteredState from "@components/layout/CenteredState.vue";
import { useForm } from "@inertiajs/vue3";
import EmptyState from "@components/feedback/EmptyState.vue";
import FieldNote from "@components/form/FieldNote.vue";
import ChatComposer from "../form/ChatComposer.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ScriptChatStartData } from "@generated/types/chat";

/**
 * The Chat tab of a script nobody talked about yet: what it is for, and the box whose first message starts the chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    start: ScriptChatStartData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    body: "",
    files: [] as File[],
});

// ----------[ Methods ]----------

function send(): void {
    form.post(props.start.url, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col gap-2 px-3 pb-3.5" data-script-chat-start>
        <CenteredState>
            <EmptyState
                density="panel"
                :icon="start.notice.icon"
                :title="start.notice.title"
                :text="start.notice.text"
            />
            <template v-if="!start.hasAccount">
                <SecondaryButton :href="start.addAccountHref">{{ start.addAccountLabel }}</SecondaryButton>
            </template>
        </CenteredState>
        <template v-if="start.hasAccount">
            <template v-if="form.errors.body">
                <FieldNote tone="error">{{ form.errors.body }}</FieldNote>
            </template>
            <ChatComposer
                v-model="form.body"
                v-model:files="form.files"
                :placeholder="start.placeholder"
                :send-label="start.sendLabel"
                :is-sending="form.processing"
                @send="send"
            />
        </template>
    </div>
</template>
