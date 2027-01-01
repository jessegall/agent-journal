<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { VisitorCommentData } from "@generated/types/artifacts";
import type { PageActionData } from "@generated/types/core";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";

/**
 * What visitors of the public link wrote, apart from the comments of the journal.
 */

// ----------[ Setup ]----------

defineProps<{
    comments: VisitorCommentData[];
    removeAll: PageActionData[];
}>();
</script>

<template>
    <section v-if="comments.length > 0" class="mb-6 flex flex-col gap-3" data-visitor-comments>
        <article
            v-for="comment in comments"
            :key="comment.id"
            class="rounded-lg border border-line px-3 py-2.5"
            data-visitor-comment
        >
            <p class="m-0 text-small text-text-3" data-visitor-comment-writer>
                {{ translate("artifacts.frontend.visitor_comment.writer", { name: `\u2068${comment.name}\u2069` }) }} ·
                {{ translate("artifacts.frontend.visitor_comment.version", { version: comment.version }) }} ·
                {{ dateTime(comment.sentAt) }}
            </p>
            <p class="my-1.5 text-field break-words whitespace-pre-wrap" v-text="comment.body" />
            <div class="flex flex-wrap items-center gap-2">
                <PageActionButton v-if="comment.send" :action="comment.send" />
                <span v-else-if="comment.isSent" class="text-small text-text-3" data-visitor-comment-sent>
                    {{ translate("artifacts.frontend.visitor_comment.sent") }}
                </span>
                <PageActionButton :action="comment.remove" is-quiet />
            </div>
        </article>
        <div v-if="comments.length > 1" class="flex justify-end">
            <PageActionButton v-for="action in removeAll" :key="action.label" :action="action" is-quiet />
        </div>
    </section>
</template>
