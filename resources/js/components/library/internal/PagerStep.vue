<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
defineProps<{ href?: string }>();
</script>

<template>
    <Link v-if="href" :href="href" preserve-scroll class="text-text-2 hover:underline"><slot /></Link>
    <span v-else aria-disabled="true" class="text-text-3"><slot /></span>
</template>
