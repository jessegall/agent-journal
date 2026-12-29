<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * Which screen of how many is open, with the way to the one before and after it.
 */

// ----------[ Setup ]----------

defineProps<{
    position: number;
    total: number;
    previousHref: string | null;
    nextHref: string | null;
}>();
</script>

<template>
    <nav class="flex items-center gap-1" :aria-label="translate('artifacts.frontend.screens')" data-screen-pager>
        <IconButton
            icon="chevron-back"
            shortcut="←"
            size="sm"
            :label="translate('artifacts.frontend.previous')"
            :href="previousHref ?? undefined"
            :disabled="previousHref === null"
            preserve-state
        />
        <span class="tabular-nums">{{ translate("artifacts.frontend.of", { position, total }) }}</span>
        <IconButton
            icon="chevron"
            shortcut="→"
            size="sm"
            :label="translate('artifacts.frontend.next')"
            :href="nextHref ?? undefined"
            :disabled="nextHref === null"
            preserve-state
        />
    </nav>
</template>
