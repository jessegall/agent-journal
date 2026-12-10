<script setup lang="ts">
import { router } from "@inertiajs/vue3";

defineProps<{ layout: { items: string[] } }>();

function nextItems(): void {
    router.reload({ only: ["layout.items"] });
}
</script>

<template>
    <button type="button" @click="nextItems">{{ layout }}</button>
</template>
