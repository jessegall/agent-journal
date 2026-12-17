<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

/**
 * The title of a record card, leading to the record's page.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
    title: string;
}>();
</script>

<template>
    <p class="text-body font-medium text-text">
        <Link :href="href" class="hover:underline" data-record-card-title>{{ title }}</Link>
    </p>
</template>
