<script setup lang="ts">
import { computed, nextTick, useTemplateRef, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import type { BodyHeight } from "@components/dialog/dialogSizes";
import FadeSwap from "@components/feedback/FadeSwap.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { focusFirstFieldOfDialog } from "@shared/firstField";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import { provideDialogValues } from "@shared/useHostValues";

/**
 * The frame of the open dialog, which has its full size from its first frame: lines while its first read runs, Try again
 * when a read fails, then its content on the same spot. What it was read for stands at the left of the footer; a form
 * gives its own way on, which comes with the way out once it is read. Its size and the height of its body land on the dialog.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        title?: string;
        closeLabel?: string;
        keepsBar?: boolean;
        bodyHeight?: BodyHeight;
    }>(),
    {
        title: undefined,
        closeLabel: undefined,
        keepsBar: false,
        bodyHeight: "middle",
    },
);

const slots = defineSlots<{
    header?: () => unknown;
    default?: (props: { isReading: boolean }) => unknown;
    secondary?: () => unknown;
    actions?: () => unknown;
}>();

const WAITING = translate("core.frontend.dialog.reading.waiting");
const TRY_AGAIN = translate("core.frontend.words.try_again");
const OPENING_MILLISECONDS = 180;
const OPENED_AT = performance.now();

// ----------[ State ]----------

const body = useTemplateRef<HTMLElement>("body");

// ----------[ Composables ]----------

const { opened, status, failure, isReading, reload, close } = useDialog();

// ----------[ Computed ]----------

const isRead = computed(() => status.value === "read");
const isWayOutShown = computed(() => isRead.value || !slots.actions);
const restOfOpening = computed(() => (isRead.value ? openingLeft() : 0));

// ----------[ Watchers ]----------

watch(isRead, takeCursor);

// ----------[ Lifecycle ]----------

provideDialogValues();

// ----------[ Methods ]----------

async function takeCursor(): Promise<void> {
    await nextTick();
    focusFirstFieldOfDialog(body.value);
}

function openingLeft(): number {
    return Math.max(0, Math.round(OPENED_AT + OPENING_MILLISECONDS - performance.now()));
}
</script>

<template>
    <Dialog open :title="title || opened?.title || WAITING" :body-height="bodyHeight" @close="close">
        <template v-if="$slots.header" #header><slot name="header" /></template>
        <FadeSwap class="h-full grid-rows-[minmax(0,1fr)]" :swap-key="status" :delay="restOfOpening">
            <SwitchCase :value="status">
                <template #waiting>
                    <SkeletonLines class="px-4 py-4.5" :label="WAITING" data-reading-wait />
                </template>
                <template #failed>
                    <div
                        class="flex h-full flex-col items-center justify-center gap-3 px-4"
                        role="alert"
                        data-reading-failure
                    >
                        <p class="m-0 text-body text-text-3" v-text="failure" />
                        <SecondaryButton data-reading-retry @click="reload()">{{ TRY_AGAIN }}</SecondaryButton>
                    </div>
                </template>
                <template #read>
                    <div ref="body" class="h-full"><slot :is-reading="isReading" /></div>
                </template>
            </SwitchCase>
        </FadeSwap>
        <template v-if="$slots.secondary && isRead" #secondary><slot name="secondary" /></template>
        <template v-if="closeLabel || $slots.actions" #footer>
            <template v-if="closeLabel && isWayOutShown">
                <GhostButton @click="close">{{ closeLabel }}</GhostButton>
            </template>
            <template v-if="isRead"><slot name="actions" /></template>
            <div v-else-if="keepsBar" class="min-h-8" data-bar-held />
        </template>
    </Dialog>
</template>
