<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { BreadcrumbData } from "@generated/types/core";

/**
 * The pages above the open one of a dashboard, the first one first, each a link back.
 */

// ----------[ Setup ]----------

defineProps<{
    parents: BreadcrumbData[];
}>();
</script>

<template>
    <nav class="-ml-1 flex min-w-0 flex-wrap items-center gap-1 text-body text-text" data-dashboard-path>
        <template v-for="(parent, index) in parents" :key="parent.href">
            <template v-if="index > 0">
                <Icon name="chevron" :size="12" class="flex-none text-text-4" />
            </template>
            <Link
                :href="parent.href"
                class="flex h-7 min-w-0 items-center gap-1 rounded-control px-1 hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-11"
                data-dashboard-back
            >
                <template v-if="index === 0"><Icon name="chevron-back" :size="14" /></template>
                <span class="truncate">{{ parent.label }}</span>
            </Link>
        </template>
    </nav>
</template>
