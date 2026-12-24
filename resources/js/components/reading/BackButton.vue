<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import type { PageBefore } from "@shared/pageBefore";

/**
 * The one way out of a reading page: back to where the reader was, by name, with the key that does the same.
 */

// ----------[ Setup ]----------

defineProps<{
    page: PageBefore;
}>();
</script>

<template>
    <Link
        :href="page.href"
        class="flex h-8 min-w-0 items-center gap-2 rounded-control px-2 text-body text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        data-reading-back
    >
        <Icon name="chevron-back" :size="13" />
        <span class="min-w-0 truncate">{{ page.label }}</span>
        <KeyboardKey variant="boxed" decorative class="ml-0.5 text-meta max-[760px]:hidden">Esc</KeyboardKey>
    </Link>
</template>
