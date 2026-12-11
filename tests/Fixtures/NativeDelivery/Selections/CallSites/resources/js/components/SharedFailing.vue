<script setup lang="ts">
import { router } from "@inertiajs/vue3";

function refresh(): void {
    router.reload({ only: ["panel.items"] });
}
</script>

<template>
    <button type="button" @click="refresh">Refresh</button>
</template>
