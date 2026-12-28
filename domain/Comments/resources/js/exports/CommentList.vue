<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Textarea from "@components/form/Textarea.vue";
import type { CommentPanelData, PanelCommentData } from "@generated/types/comments";
import { useEditorWords } from "@shared/editorWords";
import { addressedWordsKey, type QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { quotedWordsOf, quoteValuesOf } from "../commentQuotes";
import CommentQuote from "../components/comment/CommentQuote.vue";
import PanelComment from "../components/comment/PanelComment.vue";

/**
 * The comments on a text beside it, each with the words it is about, and the field for a new one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    comments: CommentPanelData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");
const replied = ref<PanelCommentData | null>(null);

const form = useForm({
    text: "",
});

// ----------[ Composables ]----------

const { quote, marked, pointed, show } = useEditorWords();

// ----------[ Computed ]----------

const placeholder = computed(() =>
    replied.value
        ? translate("comments.frontend.panel.write_reply", { name: replied.value.authorName })
        : translate("comments.frontend.panel.write"),
);

// ----------[ Watchers ]----------

watch(
    [() => props.comments.comments, quote],
    ([comments, chosen]) => {
        const quoted = comments.flatMap((comment) => quotedWordsOf(comment) ?? []);

        marked.value = chosen === null ? quoted : [...quoted, chosen];
    },
    { immediate: true },
);

watch(quote, startWriting, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(() => {
    startWriting(quote.value);
    showAddressed();
});

onBeforeUnmount(() => {
    marked.value = [];
    pointed.value = null;
    quote.value = null;
});

// ----------[ Methods ]----------

function startWriting(chosen: QuotedWords | null): void {
    if (chosen === null) return;

    replied.value = null;
    field.value?.focus();
}

function showAddressed(): void {
    const comment = props.comments.comments.find(({ key }) => key === addressedWordsKey());

    if (comment !== undefined) showWordsOf(comment);
}

function reply(comment: PanelCommentData): void {
    quote.value = null;
    replied.value = comment;
    field.value?.focus();
}

function showWordsOf(comment: PanelCommentData): void {
    const quoted = quotedWordsOf(comment);

    if (quoted !== null) show(quoted);
}

function resolve(comment: PanelCommentData): void {
    if (!comment.resolveHref) return;

    useForm({}).post(comment.resolveHref, {
        async: true,
        preserveState: true,
        preserveScroll: true,
        only: ["comments"],
    });
}

function stop(): void {
    quote.value = null;
    replied.value = null;
}

function send(): void {
    if (form.text.trim() === "" || form.processing) return;

    form.transform((values) => ({ ...values, ...quoteValuesOf(quote.value) })).post(
        replied.value?.replyHref ?? props.comments.sendHref,
        {
            async: true,
            preserveState: true,
            preserveScroll: true,
            only: ["comments"],
            onSuccess: () => {
                form.reset();
                stop();
            },
        },
    );
}
</script>

<template>
    <div class="flex min-h-full flex-col gap-1 p-2" data-comment-list>
        <template v-if="comments.comments.length === 0">
            <p class="px-2 py-1.5 text-field text-text-3">
                {{ translate("comments.frontend.panel.empty") }}
            </p>
        </template>
        <template v-for="comment in comments.comments" :key="comment.key">
            <PanelComment
                :comment="comment"
                @show="showWordsOf(comment)"
                @point="pointed = $event"
                @reply="reply(comment)"
                @resolve="resolve(comment)"
            />
        </template>
        <form
            class="mx-1 mt-2 flex flex-col gap-1.5 rounded-field bg-hover px-2.5 py-1.75 focus-within:outline-2 focus-within:outline-focus"
            data-comment-form
            :data-unsaved-name="translate('core.frontend.shell.app_update_bar.unsaved_comment')"
            @submit.prevent="send"
        >
            <template v-if="quote">
                <CommentQuote :words="quote.words" @show="show(quote)" />
            </template>
            <Textarea
                ref="field"
                v-model="form.text"
                bare
                grows
                :rows="1"
                :placeholder="placeholder"
                :aria-label="placeholder"
                @keydown.enter.meta.prevent="send"
                @keydown.enter.ctrl.prevent="send"
                @keydown.esc="stop"
            />
            <template v-if="form.errors.text">
                <p role="alert" class="text-small text-danger">{{ form.errors.text }}</p>
            </template>
            <template v-if="form.text.trim()">
                <PrimaryButton type="submit" size="small" class="self-end" :pending="form.processing">
                    {{ translate("comments.frontend.panel.comment") }}
                </PrimaryButton>
            </template>
        </form>
    </div>
</template>
