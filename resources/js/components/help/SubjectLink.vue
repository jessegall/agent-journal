<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { ReadingLinkData } from "@/generated/types/core";

/**
 * A subject on the first page of the help: its icon and its name.
 */

// ----------[ Setup ]----------

defineProps<{
    link: ReadingLinkData;
}>();
</script>

<template>
    <Link
        :href="link.href"
        class="-mx-2 flex min-h-11.5 items-center gap-3 rounded-field px-2 text-body text-text hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:min-h-12 max-[760px]:text-[15px]"
        data-help-subject
    >
        <template v-if="link.icon">
            <Icon :name="link.icon" :size="16" class="flex-none text-text-2" />
        </template>
        <span class="min-w-0 truncate">{{ link.label }}</span>
    </Link>
</template>
