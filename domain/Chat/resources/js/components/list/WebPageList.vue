<script setup lang="ts">
import TextLink from "@components/text/TextLink.vue";
import type { WebPageData } from "@generated/types/chat";

/**
 * The pages an agent found on the web, each a link to it with the site it stands on.
 */

// ----------[ Setup ]----------

defineProps<{
    pages: WebPageData[];
}>();
</script>

<template>
    <ul class="flex flex-col gap-2">
        <template v-for="page in pages" :key="page.url">
            <li class="flex min-w-0 flex-col text-body" data-web-page>
                <TextLink :href="page.url" class="truncate">{{ page.title }}</TextLink>
                <span class="truncate text-small text-text-3">{{ page.site }}</span>
            </li>
        </template>
    </ul>
</template>
