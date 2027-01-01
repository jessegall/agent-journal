<script setup lang="ts">
import { computed } from "vue";
import type { CodeLookup, CodePlace } from "@components/code/codePlace";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { CodeAnswerData, CodeChatData, CodeWordsData } from "@generated/types/code";
import type { TextWordsOfferData } from "@generated/types/core";
import { nameOf } from "../../fileTree";
import FileCode from "./FileCode.vue";
import FileRefusal from "./FileRefusal.vue";

/**
 * The file in front: its code, its picture, or why it does not show. Lines chosen in the code are quoted, made a task,
 * commented on or asked about.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    path: string;
    answer?: CodeAnswerData;
    address: string;
    quoteSource: string;
    focusLine: number | null;
    offers: TextWordsOfferData[];
    comments: CodeWordsData[];
    chat: CodeChatData | null;
    sendHref: string | null;
    withChat: (work: (chat: CodeChatData) => void) => void;
    say: (words: string, asks: boolean) => void;
}>();

const emit = defineEmits<{
    place: [place: CodePlace];
    lookup: [asked: CodeLookup];
    retry: [];
}>();

// ----------[ Computed ]----------

const name = computed(() => nameOf(props.path));
const file = computed(() => props.answer?.file ?? null);
const refusal = computed(() => props.answer?.refusal ?? null);

const picture = computed(() =>
    file.value?.type === "picture" ? `data:${file.value.media};base64,${file.value.content}` : null,
);

const shown = computed(() => {
    if (props.answer === undefined) return "reading";
    if (refusal.value !== null) return "refused";

    return picture.value === null ? "code" : "picture";
});
</script>

<template>
    <div class="h-full min-h-0" :data-open-file="path">
        <SwitchCase :value="shown">
            <template #reading>
                <SkeletonLines class="px-12 py-4" :count="12" :label="name" />
            </template>
            <template #refused>
                <div class="flex h-full items-center justify-center">
                    <FileRefusal :refusal="refusal!" @retry="emit('retry')" />
                </div>
            </template>
            <template #picture>
                <div class="flex h-full items-center justify-center overflow-auto p-6" scroll-region>
                    <img :src="picture!" :alt="name" class="max-h-full max-w-full object-contain" />
                </div>
            </template>
            <template #code>
                <FileCode
                    :path="path"
                    :name="name"
                    :text="file?.text ?? ''"
                    :address="address"
                    :quote-source="quoteSource"
                    :focus-line="focusLine"
                    :offers="offers"
                    :comments="comments"
                    :chat="chat"
                    :send-href="sendHref"
                    :with-chat="(work) => withChat(work)"
                    :say="(words, asks) => say(words, asks)"
                    @place="(place) => emit('place', place)"
                    @lookup="(asked) => emit('lookup', asked)"
                />
            </template>
        </SwitchCase>
    </div>
</template>
