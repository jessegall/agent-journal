<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";

/**
 * The path on a phone: an arrow with the name of the page above, where a press goes.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    href: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="-mx-1.5 flex h-10 min-w-0 items-center gap-2 rounded-control px-1.5 text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
        data-breadcrumb-back
    >
        <Icon name="back" :size="14" class="flex-none" />
        <span class="truncate">{{ label }}</span>
    </Link>
</template>
