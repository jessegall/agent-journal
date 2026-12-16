<script setup lang="ts">
import { router } from "@inertiajs/vue3";

function stop(): void {
    router
        .optimistic(() => ({ stopped: true }))
        .post("/stop", {}, { preserveScroll: true });
}
</script>

<template>
    <div @click="stop" />
</template>
