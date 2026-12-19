<script setup lang="ts">
import DialogLoading from "@components/dialog/DialogLoading.vue";
import { router } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import SettledContent from "@components/layout/SettledContent.vue";
import { pageComponent } from "@layouts/pageComponents";
import { dialogBackdrop, provideDialogPageClose } from "@shared/dialogPage";
import type { DialogPageData, PageComponentData } from "@generated/types/core";

/**
 * A dialog page: its body in a dialog over the page it was opened from, with a spinner until the body is ready and a fade
 * between two steps. Closing it opens that page again with the dialog's values, or the dialog's close address when it was
 * opened on its own. A dialog that has a value the page behind it takes, such as the project it made, closes by itself.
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

const isFinished = computed(() => {
    const takenValues = dialogBackdrop.value?.props.dialogValues;

    return Array.isArray(takenValues) && takenValues.some((name) => name in props.dialog.closeValues);
});

// ----------[ Watchers ]----------

watch(isFinished, closeFinished, { immediate: true });

// ----------[ Lifecycle ]----------

provideDialogPageClose(close);

// ----------[ Methods ]----------

function close(): void {
    const address = dialogBackdrop.value?.url ?? props.dialog.closeHref;

    router.visit(address, { data: props.dialog.closeValues });
}

function closeFinished(): void {
    if (isFinished.value) close();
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
