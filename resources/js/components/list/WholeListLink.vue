<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";

/**
 * The link under a few lines of a list to the page that holds them all; its words are the slot.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="inline-flex min-h-8 items-center gap-1.5 text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-11"
    >
        <slot />
        <Icon name="chevron" :size="13" />
    </Link>
</template>
