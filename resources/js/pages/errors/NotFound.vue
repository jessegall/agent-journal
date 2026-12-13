<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";

/**
 * An address with no page, or a record that does not exist, with a way back to the home page.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    text: string;
    homeLabel: string;
    homeUrl: string;
}>();
</script>

<template>
    <EmptyState class="h-full" :title="title" :text="text" icon="search">
        <PrimaryButton :href="homeUrl">{{ homeLabel }}</PrimaryButton>
    </EmptyState>
</template>
