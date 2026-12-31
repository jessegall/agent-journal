<script setup lang="ts">
import BreadcrumbBack from "@components/navigation/BreadcrumbBack.vue";

/**
 * The way back above the heading of a settings page, such as from one extension to the list.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    href: string;
}>();
</script>

<template>
    <div class="flex flex-none px-settings pt-1 @2xl/page:pt-3" data-settings-back>
        <BreadcrumbBack :label="label" :href="href" />
    </div>
</template>
