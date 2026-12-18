<script setup lang="ts">
import DialogLoading from "@components/dialog/DialogLoading.vue";
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import SettledContent from "@components/layout/SettledContent.vue";
import { pageComponent } from "@layouts/pageComponents";
import { dialogBackdrop, provideDialogPageClose } from "@shared/dialogPage";
import type { DialogPageData, PageComponentData } from "@generated/types/core";

/**
 * A dialog page: its body in a dialog over the page it was opened from, with a spinner until the body is ready and a fade
 * between two steps. Closing it opens that page again with the dialog's values, or the dialog's close address when it was
 * opened on its own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: DialogPageData;
    body: PageComponentData;
    pageProps: Record<string, unknown>;
}>();

// ----------[ Computed ]----------

const bodyComponent = computed(() => pageComponent(props.body));
const bodyKey = computed(() => `${props.body.owner ?? ""}/${props.body.path}`);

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
        <Transition leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0" mode="out-in">
            <Suspense :key="bodyKey">
                <SettledContent>
                    <component :is="bodyComponent" v-bind="pageProps" />
                </SettledContent>
                <template #fallback><DialogLoading :label="dialog.loadingLabel" /></template>
            </Suspense>
        </Transition>
    </Dialog>
</template>
