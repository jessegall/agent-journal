<script setup lang="ts">
import { computed } from "vue";
import { provideRecordNavigation } from "@components/reader/recordNavigation";
import type { PagePanelData } from "@/generated/types/core";
import { returnFrom } from "@shared/panelReturns";
import { usePage } from "@inertiajs/vue3";

/**
 * A record open in a panel beside a page, whose own header is the header of the panel: it leads back to where the record
 * was opened, or to its list when it was opened by its address, and closes the panel. The page beside it stays as it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
}>();

// ----------[ Computed ]----------

const page = usePage();
const backHref = computed(() => returnFrom(recordPath()) ?? props.panel.backHref ?? "");

// ----------[ Methods ]----------

/** The address of the record itself, also while one of its own pages shows. */
function recordPath(): string {
    const list = new URL(props.panel.backHref ?? "", window.location.origin).pathname;
    const path = new URL(page.url, window.location.origin).pathname;
    const [record = ""] = path.slice(list.length + 1).split("/");

    return `${list}/${record}`;
}

// ----------[ Lifecycle ]----------

provideRecordNavigation(() => ({
    back: { href: backHref.value, label: props.panel.backLabel },
    close: { href: props.panel.closeHref ?? "" },
    isInPanel: true,
}));
</script>

<template>
    <slot />
</template>
