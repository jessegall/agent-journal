<script setup lang="ts">
import { router } from "@inertiajs/vue3";

const props = defineProps<{ href: string }>();

function save(): void {
    router.post(props.href, {}, { preserveScroll: true });
}

function reload(): void {
    router.reload({ only: ["rows"] });
}
</script>

<template>
    <div @click="save" />
</template>
