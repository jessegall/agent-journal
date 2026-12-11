<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";

const { value: unreadCount } = useProp<number>("unreadCount");

function refresh(): void {
    router.reload({ only: ["unreadCount"] });
}
</script>

<template>
    <button type="button" @click="refresh">{{ unreadCount }}</button>
</template>
