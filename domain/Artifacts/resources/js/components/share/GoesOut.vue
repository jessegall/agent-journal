<script setup lang="ts">
import { translate } from "@shared/translate";

/**
 * What a public link sends out, folded to one line that says how much.
 */

// ----------[ Setup ]----------

defineProps<{
    summary: string | null;
    screens: string[];
    files: string[];
    hasCode?: boolean;
}>();
</script>

<template>
    <details class="text-small text-text-3" data-share-goes-out>
        <summary class="cursor-pointer">{{ summary }}</summary>
        <ul class="m-0 mt-1.5 flex list-none flex-col gap-0.5 pl-0 wrap-anywhere text-text-2" data-share-screens>
            <template v-for="(name, at) in screens" :key="at">
                <li>{{ name }}</li>
            </template>
        </ul>
        <ul class="m-0 mt-1.5 flex list-none flex-col gap-0.5 pl-0 wrap-anywhere" data-share-files>
            <template v-for="name in files" :key="name">
                <li>{{ name }}</li>
            </template>
        </ul>
        <ul class="m-0 mt-1.5 flex list-disc flex-col gap-0.5 pl-5">
            <template v-if="hasCode">
                <li>{{ translate("artifacts.frontend.review.includes_code") }}</li>
            </template>
            <li>{{ translate("artifacts.frontend.review.saved_copies") }}</li>
            <li>{{ translate("artifacts.frontend.review.hidden") }}</li>
            <li>{{ translate("artifacts.frontend.share.warning") }}</li>
        </ul>
    </details>
</template>
