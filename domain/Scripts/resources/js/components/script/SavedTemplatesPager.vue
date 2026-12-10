<script setup lang="ts">
import PagerStep from "@components/list/PagerStep.vue";
import type { SavedTemplatesData } from "@generated/types/scripts";

/**
 * The previous and next steps through the pages of saved templates.
 */
defineProps<{
    meta: SavedTemplatesData["saved"]["meta"];
    texts: Record<string, string>;
}>();
</script>

<template>
    <div class="flex justify-between">
        <template v-if="meta.prev_page_url">
            <PagerStep
                :href="meta.prev_page_url"
                :only="['savedTemplates']"
                preserve-state
                preserve-errors
            >{{ texts.previousTemplates }}</PagerStep>
        </template>
        <template v-if="meta.next_page_url">
            <PagerStep
                :href="meta.next_page_url"
                :only="['savedTemplates']"
                preserve-state
                preserve-errors
            >{{ texts.nextTemplates }}</PagerStep>
        </template>
    </div>
</template>
