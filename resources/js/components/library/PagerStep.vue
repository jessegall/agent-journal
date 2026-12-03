<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
defineProps<{ href?: string }>();
</script>

<template>
    <template v-if="href">
        <Link :href="href" preserve-scroll class="text-text-2 hover:underline"><slot /></Link>
    </template>
    <template v-else>
        <span aria-disabled="true" class="text-text-3"><slot /></span>
    </template>
</template>
