<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { InfiniteScroll } from "@inertiajs/vue3";
import { ref } from "vue";
import type { CommentList } from "@generated/types/comments";
import type { RecordReadsData } from "@generated/types/comments";
import Button from "@components/button/Button.vue";
import CommentComposer from "./CommentComposer.vue";
import CommentItem from "./CommentItem.vue";
import CommentLocation from "./CommentLocation.vue";
import type { CommentThread } from "./commentThreads";

/**
 * A record's comments, oldest first, each later page added below on request through Inertia's infinite scroll of the
 * page's comments, and the form that writes one; without the record's version the form offers no text choices.
 */
defineProps<{
    target: string;
    comments: CommentList;
    version?: string;
    reads?: RecordReadsData;
    thread?: CommentThread;
}>();

const openedId = ref<string | null>(null);
</script>

<template>
    <TitledSection title="Comments">
        <InfiniteScroll data="comments" manual only-next preserve-url class="flex flex-col gap-2" aria-label="Comments">
            <template v-for="item in comments.items" :key="item.comment.id">
                <CommentItem :item="item" :current-version="version" @open="openedId = $event" />
            </template>
            <template #next="{ fetch, hasMore, loading }">
                <template v-if="hasMore">
                    <div>
                        <Button :pending="loading" @click="fetch">Show more comments</Button>
                    </div>
                </template>
            </template>
        </InfiniteScroll>
        <template v-if="openedId">
            <CommentLocation
                :target="target"
                :comment-id="openedId"
                :found="reads?.commentLocation"
                @close="openedId = null"
            />
        </template>
        <CommentComposer :target="target" :version="version" :reads="reads" :thread="thread" />
    </TitledSection>
</template>
