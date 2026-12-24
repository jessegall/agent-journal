<script setup lang="ts">
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import type { BreadcrumbData } from "@/generated/types/core";

/**
 * The bar above a page that stands below another one, with the path to it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    breadcrumbs: BreadcrumbData[];
}>();
</script>

<template>
    <header class="flex h-11 flex-none items-center border-b border-line px-4" data-app-topbar>
        <Breadcrumbs :steps="breadcrumbs" :title="title" />
    </header>
</template>
