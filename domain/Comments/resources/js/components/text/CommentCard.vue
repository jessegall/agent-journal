<script setup lang="ts">
import { computed } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { quoteValuesOf } from "../../commentQuotes";
import type { CommentTalk, ShownComment } from "../../commentTalks";
import { NEW_TALK } from "../../openComment";
import CommentField from "../comment/CommentField.vue";
import CommentWords from "../comment/CommentWords.vue";
import ResolvedLine from "../comment/ResolvedLine.vue";

/**
 * What the card at some words of a text holds: the field for a new comment on them; or a talk with the way to the ones
 * before and after it, Resolve and the field for an answer; or the one line of a talk just resolved, with Undo. Another
 * use names a new one, says who it goes to and may hold back its sending.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    talk: CommentTalk<ShownComment> | null;
    written: QuotedWords | null;
    isResolved: boolean;
    isGone: boolean;
    position: number;
    count: number;
    sendHref: string;
    values?: Record<string, string | number | null>;
    heading?: string;
    submit?: string;
    note?: string;
    holdsFor?: (send: () => void) => boolean;
}>();

const emit = defineEmits<{
    step: [by: number];
    resolve: [];
    undo: [];
    close: [];
    sent: [];
}>();

const draft = defineModel<string>("draft", { default: "" });

const HEADER =
    "flex h-9 flex-none items-center pr-1 pl-3 text-small text-text-3 pointer-coarse:h-11 pointer-coarse:pl-4";

// ----------[ Computed ]----------

const start = computed(() => props.talk?.start);

const shownCase = computed(() => {
    if (props.talk === null) return NEW_TALK;

    return props.isResolved ? "resolved" : "talk";
});

const comments = computed(() => (props.talk === null ? [] : [props.talk.start, ...props.talk.answers]));
</script>

<template>
    <SwitchCase :value="shownCase">
        <template #new>
            <header :class="HEADER">
                <span class="flex-1">{{ heading ?? translate("comments.frontend.text.new") }}</span>
                <CloseButton :label="translate('core.frontend.words.close')" @click="emit('close')" />
            </header>
            <CommentField
                v-model="draft"
                class="px-3 pb-3 pointer-coarse:px-4"
                :href="sendHref"
                :values="{ ...values, ...quoteValuesOf(written) }"
                :placeholder="translate('comments.frontend.panel.write')"
                :submit="submit ?? translate('comments.frontend.panel.comment')"
                :holds-for="holdsFor"
                starts-writing
                @sent="emit('sent')"
            >
                <template v-if="note">
                    <span class="mr-auto min-w-0 truncate text-small text-text-3" data-comment-to>{{ note }}</span>
                </template>
            </CommentField>
        </template>
        <template #talk>
            <header :class="HEADER">
                <span class="flex-1 tabular-nums" data-comment-position>
                    {{ translate("comments.frontend.text.position", { position, count }) }}
                </span>
                <template v-if="count > 1">
                    <IconButton
                        icon="chevron-back"
                        size="lg"
                        round
                        :label="translate('comments.frontend.text.before')"
                        data-comment-before
                        @click="emit('step', -1)"
                    />
                    <IconButton
                        icon="chevron"
                        size="lg"
                        round
                        :label="translate('comments.frontend.text.next')"
                        data-comment-next
                        @click="emit('step', 1)"
                    />
                </template>
                <IconButton
                    icon="tick"
                    size="lg"
                    round
                    :label="translate('comments.frontend.panel.resolve')"
                    data-comment-resolve
                    @click="emit('resolve')"
                />
                <CloseButton :label="translate('core.frontend.words.close')" @click="emit('close')" />
            </header>
            <div class="grid max-h-65 gap-3 overflow-y-auto px-3 pointer-coarse:px-4" data-comment-talk>
                <template v-if="isGone">
                    <div class="grid gap-1.5 text-small text-text-3" data-comment-gone>
                        <p>{{ translate("comments.frontend.text.gone") }}</p>
                        <p class="line-clamp-2 border-l-2 border-border-3 pl-2">{{ start?.quote }}</p>
                    </div>
                </template>
                <template v-for="comment in comments" :key="comment.key">
                    <CommentWords :comment="comment" />
                </template>
            </div>
            <CommentField
                v-model="draft"
                class="px-3 pt-2.5 pb-3 pointer-coarse:px-4"
                :href="start?.replyHref ?? sendHref"
                :placeholder="translate('comments.frontend.text.write_answer')"
                :submit="translate('comments.frontend.text.answer')"
            />
        </template>
        <template #resolved>
            <ResolvedLine class="pr-1.5 pl-3" @undo="emit('undo')">
                <CloseButton :label="translate('core.frontend.words.close')" @click="emit('close')" />
            </ResolvedLine>
        </template>
    </SwitchCase>
</template>
