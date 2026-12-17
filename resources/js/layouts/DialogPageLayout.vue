<script setup lang="ts">
import DialogLoading from "@components/dialog/DialogLoading.vue";
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import { pageComponent } from "@layouts/pageComponents";
import { dialogBackdrop, provideDialogPageClose } from "@shared/dialogPage";
import type { DialogPageData, PageComponentData } from "@generated/types/core";

/**
 * A dialog page: its body in a dialog over the page it was opened from. Closing it opens that page again, or the
 * dialog's own address when it was opened on its own, with the values the dialog gives it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: DialogPageData;
    body: PageComponentData;
    pageProps: Record<string, unknown>;
}>();

// ----------[ Computed ]----------

const bodyComponent = computed(() => pageComponent(props.body));

// ----------[ Lifecycle ]----------

provideDialogPageClose(close);

// ----------[ Methods ]----------

function close(): void {
    const address = dialogBackdrop.value?.url ?? props.dialog.closeHref;

    router.visit(address, { data: props.dialog.closeValues });
}
</script>

<template>
    <Dialog open :title="dialog.title" @close="close">
        <Suspense>
            <component :is="bodyComponent" v-bind="pageProps" />
            <template #fallback><DialogLoading :label="dialog.loadingLabel" /></template>
        </Suspense>
    </Dialog>
</template>
