<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { reloadProps } from "@shared/partialReloads";

function readAgain(): void {
    reloadProps({ only: ["rows"] });
    router.reload({ only: ["rows"], preserveErrors: true });
}

function visit(href: string): void {
    router.get(href, {}, { preserveState: true });
}
</script>

<template>
    <div @click="readAgain" @dblclick="visit('/rows')" />
</template>
