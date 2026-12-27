<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, watch } from "vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { DialogReferenceData } from "@generated/types/core";
import { useDialog, type DialogValues } from "@shared/useDialog";
import { pathOf } from "@shared/pathOf";

/**
 * Draws the dialog open over the page with its own component, also when the page it was opened from is not its own. It
 * closes when another page opens. A dialog the server names after a form, as its next step, opens by itself.
 */

// ----------[ Types ]----------

type FlashedDialog = DialogReferenceData & { values: Record<string, string> };

// ----------[ Composables ]----------

const page = usePage<{ dialog?: DialogValues | null }>();
const { opened, content, open, close, take } = useDialog();

// ----------[ Computed ]----------

const brought = computed(() => page.props.dialog);
const flashed = computed(() => page.flash?.dialog as FlashedDialog | undefined);
const path = computed(() => pathOf(page.url));
const named = computed(() => opened.value?.reference.component ?? null);
const component = computed(() => (named.value ? pageComponent(named.value) : OpenedDialog));

// ----------[ Watchers ]----------

watch(flashed, openFlashed, { immediate: true });
watch(brought, take);
watch(path, close);

// ----------[ Lifecycle ]----------

onUnmounted(close);

// ----------[ Methods ]----------

function openFlashed(dialog?: FlashedDialog): void {
    if (!dialog) return;

    const { values, ...reference } = dialog;

    open(reference, { values });
}
</script>

<template>
    <template v-if="opened">
        <component :is="component" :key="named?.path" v-bind="opened.props()" :content="content" @close="close" />
    </template>
</template>
