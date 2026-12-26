<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";

/**
 * A part of the page of an integration: its title, how many lines it has, and the lines.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count?: number;
}>();
</script>

<template>
    <TitledSection :title="title" :count="count" is-inset>
        <template v-if="$slots.aside" #aside><slot name="aside" /></template>
        <ul class="m-0 list-none p-0">
            <slot />
        </ul>
    </TitledSection>
</template>
