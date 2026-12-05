<script setup lang="ts">
import SkeletonBar from "@components/feedback/SkeletonBar.vue";

withDefaults(defineProps<{ label?: string }>(), { label: "Loading the chat…" });

const MESSAGES = [
    { own: true, width: "43%", lines: ["82%"] },
    { own: false, width: "64%", lines: ["92%", "65%", "73%"] },
    { own: true, width: "34%", lines: ["91%"] },
    { own: false, width: "52%", lines: ["83%", "61%"] },
];
</script>

<template>
    <div role="status" class="flex min-h-0 flex-1 flex-col gap-2" data-chat-skeleton>
        <span class="sr-only">{{ label }}</span>
        <div class="flex min-h-0 flex-1 flex-col gap-6 overflow-hidden pt-[22px] pb-[18px]" aria-hidden="true">
            <template v-for="message in MESSAGES" :key="message.width">
                <div
                    class="flex shrink-0 flex-col gap-2 px-3 py-2"
                    :class="message.own
                        ? 'self-end rounded-[10px_10px_4px_10px] bg-bubble'
                        : 'self-start rounded-[10px_10px_10px_4px] bg-bubble-agent'"
                    :style="{ width: message.width }"
                    :data-chat-skeleton-message="message.own ? 'outgoing' : 'incoming'"
                >
                    <SkeletonBar v-if="!message.own" height="item" width="32%" class="mb-1" />
                    <template v-for="width in message.lines" :key="width">
                        <SkeletonBar height="item" :width="width" />
                    </template>
                </div>
            </template>
        </div>
        <div
            class="mb-3.5 flex shrink-0 flex-col gap-2 rounded-composer border border-border-3 bg-bg pt-2.5 pr-2.5 pb-2 pl-3"
            aria-hidden="true"
            data-chat-skeleton-composer
        >
            <SkeletonBar height="item" width="38%" class="my-1" />
            <div class="flex h-6 items-center justify-between">
                <SkeletonBar height="icon" />
                <SkeletonBar height="icon" />
            </div>
        </div>
        <div class="-mt-4 flex min-h-7 shrink-0 items-center gap-2 pb-1.5" aria-hidden="true" data-chat-skeleton-agent>
            <SkeletonBar height="icon" />
            <SkeletonBar height="item" width="80px" />
            <SkeletonBar height="item" width="48px" class="@max-[560px]:hidden" />
        </div>
    </div>
</template>
