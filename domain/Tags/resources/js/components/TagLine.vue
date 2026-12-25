<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { TagLineData } from "@generated/types/tags";
import TagPicker from "./TagPicker.vue";

/**
 * The tags of a record in the line under its title, each a link to its page, then the button that puts one more on it.
 */

// ----------[ Setup ]----------

defineProps<{
    part: TagLineData;
}>();
</script>

<template>
    <span class="flex min-w-0 flex-wrap items-center gap-1.5 pl-1.5 max-[760px]:pl-0" data-tag-line>
        <template v-for="tag in part.tags" :key="tag.id">
            <Link
                :href="tag.href"
                class="inline-flex h-5.5 max-w-full items-center truncate rounded-control bg-chip px-2 text-small text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-8 pointer-coarse:px-2.5"
                data-tag
            >
                {{ tag.name }}
            </Link>
        </template>
        <TagPicker :part="part" />
    </span>
</template>
