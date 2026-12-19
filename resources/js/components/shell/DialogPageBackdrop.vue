<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import { resolvePage } from "@/framework/pages";
import { DIALOG_PAGE_COMPONENT, dialogBackdrop, provideDialogBackdrop } from "@shared/dialogPage";

/**
 * The page a dialog page was opened from, kept as it was and drawn behind the dialog.
 */

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const isDialogPage = computed(() => page.component === DIALOG_PAGE_COMPONENT);

// ----------[ Watchers ]----------

watch(() => page.url, keepPage, { immediate: true });

// ----------[ Lifecycle ]----------

provideDialogBackdrop();

// ----------[ Methods ]----------

async function keepPage(): Promise<void> {
    if (isDialogPage.value) return;

    const props = { ...page.props };
    const url = page.url;
    const component = await resolvePage(page.component);

    dialogBackdrop.value = { component, props, url };
}
</script>

<template>
    <template v-if="isDialogPage && dialogBackdrop">
        <div class="contents" inert aria-hidden="true" data-dialog-backdrop>
            <component :is="dialogBackdrop.component" v-bind="dialogBackdrop.props" />
        </div>
    </template>
</template>
