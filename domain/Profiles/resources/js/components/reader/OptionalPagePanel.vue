<script setup lang="ts">
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import type { PagePanelData } from "@generated/types/core";

/**
 * A page with its panel beside it, or the page alone where it has none.
 */

// ----------[ Setup ]----------

defineProps<{
    panel?: PagePanelData;
}>();

defineSlots<{
    default?: () => unknown;
    panel?: () => unknown;
}>();
</script>

<template>
    <template v-if="panel">
        <PagePanelLayout :panel="panel">
            <slot />
            <template v-if="panel.component" #panel>
                <slot name="panel" />
            </template>
        </PagePanelLayout>
    </template>
    <template v-else><slot /></template>
</template>
