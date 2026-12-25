<script setup lang="ts">
import { computed } from "vue";
import { provideRecordNavigation } from "@components/reader/recordNavigation";
import type { PagePanelData } from "@/generated/types/core";
import { returnFrom } from "@shared/panelReturns";
import { usePage } from "@inertiajs/vue3";

/**
 * A record open in a panel beside a page, whose own header is the header of the panel: it leads back to where the record
 * was opened, or to its list when it was opened by its address, and closes the panel. A page of no list only closes it. The
 * page beside it stays as it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
}>();

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const back = computed(() => {
    const { backHref, backLabel } = props.panel;

    return backHref === undefined
        ? undefined
        : { href: returnFrom(recordPath(backHref)) ?? backHref, label: backLabel };
});

// ----------[ Lifecycle ]----------

provideRecordNavigation(() => ({
    back: back.value,
    close: { href: props.panel.closeHref ?? "" },
    isInPanel: true,
}));

// ----------[ Methods ]----------

function recordPath(listHref: string): string {
    const list = new URL(listHref, window.location.origin).pathname;
    const path = new URL(page.url, window.location.origin).pathname;
    const [record = ""] = path.slice(list.length + 1).split("/");

    return `${list}/${record}`;
}
</script>

<template>
    <slot />
</template>
