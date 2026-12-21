<script setup lang="ts">
import { provideRecordNavigation } from "@components/reader/recordNavigation";
import type { PagePanelData } from "@/generated/types/core";

/**
 * A record open in a panel beside a page, whose own header is the header of the panel: it leads back to the list and
 * closes the panel, and the page beside it stays as it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
}>();

// ----------[ Lifecycle ]----------

provideRecordNavigation(() => ({
    back: { href: props.panel.backHref ?? "", label: props.panel.backLabel },
    close: { href: props.panel.closeHref ?? "" },
    isInPanel: true,
}));
</script>

<template>
    <slot />
</template>
