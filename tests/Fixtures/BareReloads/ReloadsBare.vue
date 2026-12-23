<script setup lang="ts">
import { router } from "@inertiajs/vue3";

function readAgain(): void {
    router.reload({ only: ["rows"] });
}

function filter(href: string): void {
    router.get(href, {}, { preserveState: true, only: ["rows"] });
}
</script>

<template>
    <div @click="readAgain" @dblclick="filter('/rows')" />
</template>
