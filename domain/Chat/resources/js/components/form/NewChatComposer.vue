<script setup lang="ts">
import { computed, onMounted, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import Textarea from "@components/form/Textarea.vue";
import { takePastedFiles } from "@shared/transferredFiles";
import { translate } from "@shared/translate";
import ComposerAttach from "./ComposerAttach.vue";
import ComposerFiles from "./ComposerFiles.vue";
import ComposerInsertedLine from "./ComposerInsertedLine.vue";
import ComposerKeyLine from "./ComposerKeyLine.vue";
import { useMessageKeys } from "../../composables/useMessageKeys";

/**
 * The one field a new chat starts from: the first message, its files, and below it what the chat runs on, with the
 * button that sends.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    isSending: boolean;
    isSendable: boolean;
}>();

const emit = defineEmits<{
    send: [];
}>();

const body = defineModel<string>("body", { required: true });
const files = defineModel<File[]>("files", { required: true });

const PLACEHOLDER = translate("chat.frontend.new_chat.placeholder");

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");

// ----------[ Composables ]----------

const { insertion, foundKey, isInsertionOpen, insert, removeFoundKey } = useMessageKeys(body, field);

// ----------[ Computed ]----------

const hasContent = computed(() => body.value.trim() !== "" || files.value.length > 0);
const isReady = computed(() => hasContent.value && foundKey.value === null && props.isSendable && !props.isSending);

// ----------[ Lifecycle ]----------

onMounted(focus);

// ----------[ Methods ]----------

function focus(): void {
    field.value?.focus();
}

function add(picked: File[]): void {
    files.value = [...files.value, ...picked];
    focus();
}

function send(): void {
    if (isReady.value) emit("send");
}

function remove(index: number): void {
    files.value = files.value.filter((_, position) => position !== index);
}

// ----------[ Exports ]----------

defineExpose({
    focus,
});
</script>

<template>
    <form
        :aria-label="PLACEHOLDER"
        class="flex w-full flex-col gap-2 rounded-composer border border-border-2 bg-raised p-2.5 focus-within:border-border-3"
        data-new-chat-composer
        @submit.prevent="send"
    >
        <template v-if="files.length > 0"><ComposerFiles :files="files" @remove-file="remove" /></template>
        <template v-if="foundKey !== null">
            <ComposerKeyLine
                class="mx-1"
                :is-savable="insertion !== null"
                @remove="removeFoundKey"
                @save="isInsertionOpen = true"
            />
        </template>
        <ComposerInsertedLine :text="body" />
        <Textarea
            ref="field"
            v-model="body"
            bare
            grows
            size="body"
            name="body"
            :rows="2"
            :readonly="isSending"
            :placeholder="PLACEHOLDER"
            :aria-label="PLACEHOLDER"
            class="block max-h-[40vh] w-full border-0 px-1 pt-0.5"
            @keydown.enter.exact.prevent="send"
            @paste="takePastedFiles($event, add)"
        />
        <div class="flex min-w-0 items-center gap-0.5">
            <slot />
            <span class="ml-auto flex flex-none items-center gap-0.5">
                <ComposerAttach @add="add" />
                <template v-if="insertion">
                    <PageComponent
                        :named="insertion"
                        v-model:open="isInsertionOpen"
                        :found-key="foundKey"
                        @insert="insert"
                    />
                </template>
                <IconButton
                    icon="enter"
                    size="lg"
                    :label="translate('chat.frontend.new_chat.send')"
                    :strong="isReady"
                    :busy="isSending"
                    :disabled="!isReady && !isSending"
                    data-new-chat-send
                    @click="send"
                />
            </span>
        </div>
    </form>
</template>
