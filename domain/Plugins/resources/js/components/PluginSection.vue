<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";

/**
 * One part of a page of the plugins under its title, with how many it holds and an action at the end of the title.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    count?: number;
}>();
</script>

<template>
    <div class="px-4 py-4 @min-[700px]:px-6" :data-plugin-section="title">
        <TitledSection :title="title" :level="3" :count="count" compact>
            <template #aside><slot name="aside" /></template>
            <slot />
        </TitledSection>
    </div>
</template>
