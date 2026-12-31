<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import SlidingBar from "@components/layout/SlidingBar.vue";
import type { ChatNoticeData } from "@generated/types/chat";

/**
 * The line above a chat that says what keeps its agent from going on: the command to run, the button that solves it or
 * why there is none, and a quiet one that refuses it. It slides away once nothing does. On a phone the detail stands below them.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: ChatNoticeData | null;
}>();
</script>

<template>
    <SlidingBar :is-shown="notice !== null">
        <template v-if="notice">
            <NoticeBar :text="notice.text">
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
