<script setup lang="ts">
import { router } from "@inertiajs/vue3";

function refreshUnread(): void {
    router.reload({ only: ["unreadCount"] });
}

function refreshInbox(): void {
    router.reload({ only: ["inboxUnread"] });
}
</script>

<template>
    <button type="button" @click="refreshUnread">{{ unreadCount }}</button>
    <button type="button" @click="refreshInbox">{{ inboxUnread }}</button>
</template>
