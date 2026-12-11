<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";

const { value: inboxUnread } = useProp<number>("inboxUnread");

function refresh(): void {
    router.reload({ only: ["inboxUnread"] });
}
</script>

<template>
    <button type="button" @click="refresh">{{ inboxUnread }}</button>
</template>
