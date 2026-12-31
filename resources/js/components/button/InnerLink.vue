<script setup lang="ts">
import { router } from "@inertiajs/vue3";

/**
 * Words that lead somewhere of their own inside a card or row that is a link itself: pressing them visits only their
 * address.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    href: string;
}>();

// ----------[ Methods ]----------

function visit(): void {
    router.visit(props.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <span
        role="link"
        tabindex="0"
        class="relative cursor-pointer underline underline-offset-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
        data-inner-link
        @click.stop.prevent="visit"
        @keydown.enter.stop.prevent="visit"
    >
        <slot />
    </span>
</template>
