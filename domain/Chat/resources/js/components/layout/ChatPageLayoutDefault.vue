<script setup lang="ts">
import NoticeBar from "@components/feedback/NoticeBar.vue";
import CopyableText from "@components/display/CopyableText.vue";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * Chat page layout default.
 */
defineProps<{ layout: ChatLayoutData }>();
</script>

<template>
    <NoticeBar :text="layout.offlineNotice">
        <CopyableText v-if="layout.offlineCommand" :text="layout.offlineCommand" />
    </NoticeBar>
</template>
