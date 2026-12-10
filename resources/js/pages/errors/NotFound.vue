<script setup lang="ts">
/**
 * An address with no page, or a record that does not exist, with a way back to the home page.
 */
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";

defineProps<{
    title: string;
    text: string;
    homeLabel: string;
    homeUrl: string;
}>();
</script>

<template>
    <div class="relative h-full">
        <EmptyState :title="title" :text="text" icon="search" fill>
            <Button variant="primary" :href="homeUrl">{{ homeLabel }}</Button>
        </EmptyState>
    </div>
</template>
