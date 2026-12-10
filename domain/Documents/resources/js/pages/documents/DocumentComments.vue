<script setup lang="ts">
import RetryNotice from "@components/feedback/RetryNotice.vue";
import { useRecordProps } from "@shared/useRecordQuery";
import { router } from "@inertiajs/vue3";
import { computed, nextTick, reactive, ref, useTemplateRef } from "vue";
import Block from "./partials/Block.vue";
import CommentBar from "./partials/CommentBar.vue";
import CommentThread from "./partials/CommentThread.vue";
import LineCommentable from "./partials/LineCommentable.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuTrigger from "@components/menu/MenuTrigger.vue";
import Button from "@components/button/Button.vue";
import type { DocumentCommentsSectionData } from "@generated/types/documents";
import { lineDraftId, newLineDraft, sendLineComment } from "@domain/documents/components/display/lineComments";
import type { LineDraft } from "@domain/documents/components/display/lineComments";

/**
 * A document's text drawn as its Markdown blocks for a reader to comment on: select text or press Comment (C) on a
 * block, and the bar opens under it. A comment names the lines of the revision read, its draft is kept for those lines,
 * and a failed send offers Retry.
 */
const props = defineProps<DocumentCommentsSectionData>();
const recordProps = useRecordProps();

const state = ref<"idle" | "sending" | "failed">("idle");
const drafts = reactive(new Map<string, LineDraft>());
const feedback = useTemplateRef<HTMLElement>("feedback");
const hasFeedback = computed(() => props.feedbackAddress !== null && props.recipients.length > 0);

/** The place, from one, of the block that holds a line of the revision. */
function blockOf(line: number): number {
    return props.blocks.findIndex((block) => line >= block.firstLine && line <= block.lastLine) + 1;
}

const commentedBlocks = computed(() => [...new Set(props.threads.map((thread) => blockOf(thread.lastLine)))]);

/** The first line of the first chosen block and the last line of the last. */
function linesOf(from: number, to: number): { first: number; last: number } {
    return { first: props.blocks[from - 1].firstLine, last: props.blocks[to - 1].lastLine };
}

function textOf(from: number, to: number): string {
    return props.blocks
        .slice(from - 1, to)
        .map((block) => block.text)
        .join(" ");
}

function threadsEndingAt(block: number) {
    return props.threads.filter((thread) => blockOf(thread.lastLine) === block);
}

function rangeWords(first: number, last: number): string {
    return first === last ? `line ${first}` : `lines ${first}–${last}`;
}

/** The draft for the lines of these blocks of this revision, made the first time it is asked for. */
function draftFor(from: number, to: number): LineDraft {
    const { first, last } = linesOf(from, to);
    const id = lineDraftId(props.target, props.revision, first, last);
    const existing = drafts.get(id);

    if (existing !== undefined) {
        return existing;
    }

    const made = newLineDraft();
    drafts.set(id, made);

    return made;
}

function send(from: number, to: number, close: () => void): void {
    const { first, last } = linesOf(from, to);
    state.value = "sending";
    sendLineComment(props.commentAddress, props.target, props.revision, first, last, draftFor(from, to), {
        only: recordProps,
        onSent: () => {
            drafts.delete(lineDraftId(props.target, props.revision, first, last));
            state.value = "idle";
            close();
        },
        onFailed: () => (state.value = "failed"),
    });
}

function sendFeedback(recipientId: string, from: number, to: number): void {
    if (props.feedbackAddress === null) {
        return;
    }

    const { first, last } = linesOf(from, to);
    router.post(
        props.feedbackAddress,
        { agent: recipientId, first_line: first, last_line: last },
        {
            preserveScroll: true,
            onSuccess: () => void nextTick(() => feedback.value?.querySelector<HTMLElement>("button")?.focus()),
        },
    );
}
</script>

<template>
    <section aria-label="Document text" class="flex flex-col gap-2">
        <LineCommentable
            :line-count="blocks.length"
            :commented-lines="commentedBlocks"
            whole-label="Comment on this document"
        >
            <template #line="{ line, selected, cursor, commented, pick, step, comment }">
                <Block
                    :kind="blocks[line - 1].type"
                    :line="line"
                    :selected="selected"
                    :cursor="cursor"
                    :commented="commented"
                    @pick="pick"
                    @step="step"
                    @comment="comment"
                    :class="{ 'ml-4.5 list-item': blocks[line - 1].type === 'item' }"
                    ><span class="rich-inline" v-html="blocks[line - 1].html"></span
                ></Block>
            </template>
            <template #thread="{ line }">
                <template v-for="thread in threadsEndingAt(line)" :key="thread.id">
                    <CommentThread
                        :author="thread.author"
                        :name="thread.recipient ?? ''"
                        :lines="rangeWords(thread.firstLine, thread.lastLine)"
                        :text="thread.text"
                        :is-sent="thread.readBy !== undefined"
                        :replies="[]"
                        :has-receipt="thread.readBy !== undefined"
                        :can-reply="false"
                        :can-open-chat="false"
                    />
                </template>
            </template>
            <template #bar="{ from, to, close }">
                <div class="flex flex-col gap-1 max-[760px]:order-last">
                    <CommentBar
                        v-model="draftFor(from, to).text"
                        :from="linesOf(from, to).first"
                        :to="linesOf(from, to).last"
                        :quote="textOf(from, to)"
                        @send="send(from, to, close)"
                        @cancel="close"
                    >
                        <template v-if="hasFeedback">
                            <div ref="feedback">
                                <MenuTrigger variant="field" label="Send feedback to">
                                    <template v-for="recipient in recipients" :key="recipient.id">
                                        <MenuItem @click="sendFeedback(recipient.id, from, to)">{{
                                            recipient.name
                                        }}</MenuItem>
                                    </template>
                                </MenuTrigger>
                            </div>
                        </template>
                    </CommentBar>
                    <template v-if="state === 'failed'">
                        <RetryNotice>
                            The comment was not sent. Your text is kept.
                            <template #action>
                                <Button size="sm" variant="bordered" @click="send(from, to, close)">Retry</Button>
                            </template>
                        </RetryNotice>
                    </template>
                </div>
            </template>
        </LineCommentable>
        <p class="mt-3.5 text-badge text-text-3">Select text to comment on it.</p>
    </section>
</template>
