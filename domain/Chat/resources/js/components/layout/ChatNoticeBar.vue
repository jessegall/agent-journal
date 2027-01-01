<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import SlidingBar from "@components/layout/SlidingBar.vue";
import { shortMoment } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { ChatNoticeData } from "@generated/types/chat";

/**
 * The line above a chat that says what keeps its agent from going on: the command to run, the button that solves it or
 * why there is none, and a quiet one that refuses it. A time in its line is written in the viewer's clock. It slides
 * away once nothing does. On a phone the detail stands below them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    notice: ChatNoticeData | null;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const text = computed(() => {
    if (!props.notice) return "";
    if (!props.notice.since) return props.notice.text;

    return props.notice.text.replace(":since", shortMoment(props.notice.since, now.value));
});
</script>

<template>
    <SlidingBar :is-shown="notice !== null">
        <template v-if="notice">
            <NoticeBar :text="text">
                <template v-if="notice.detail">
                    <span
                        class="order-last basis-full text-text-2 @md:order-none @md:basis-auto"
                        data-notice-detail
                        v-text="notice.detail"
                    />
                </template>
                <template v-if="notice.command">
                    <CopyableText :text="notice.command" />
                </template>
                <template v-if="notice.action">
                    <PageActionButton :action="notice.action" :pending="notice.isBusy" />
                </template>
                <template v-if="notice.blocker">
                    <span class="text-text-2" data-notice-blocker v-text="notice.blocker" />
                </template>
                <template v-if="notice.refusal">
                    <PageActionButton :action="notice.refusal" is-quiet />
                </template>
            </NoticeBar>
        </template>
    </SlidingBar>
</template>
