<script setup lang="ts">
import { router } from "@inertiajs/vue3";

defineProps<{ results: { items: string[] } }>();

function nextItems(): void {
    router.reload({ only: ["results"] });
}
</script>

<template>
    <button type="button" @click="nextItems">{{ results }}</button>
</template>
