<script setup lang="ts">
import DialogBody from "@components/dialog/DialogBody.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import type { BodyHeight, DialogSize } from "@components/dialog/dialogSizes";
import Scrim from "@components/dialog/Scrim.vue";
import { provideDialogStepHeadings } from "@/composables/stepHeading";

/**
 * A window over the page that you finish or close before you go on. It has its size before it opens and keeps it.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        size?: DialogSize;
        bodyHeight?: BodyHeight;
        position?: "top" | "pane";
        header?: boolean;
        initialFocus?: string;
        returnFocus?: HTMLElement;
        suspended?: boolean;
        appears?: boolean;
        leavesFocus?: boolean;
        fillsPhone?: boolean;
    }>(),
    {
        size: "md",
        bodyHeight: "hug",
        position: "top",
        header: true,
        initialFocus: undefined,
        returnFocus: undefined,
        suspended: false,
        appears: true,
        leavesFocus: false,
        fillsPhone: false,
    },
);

defineSlots<{
    description?: () => unknown;
    header?: () => unknown;
    default?: () => unknown;
    secondary?: () => unknown;
    footer?: () => unknown;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Lifecycle ]----------

provideDialogStepHeadings();
</script>

<template>
    <DialogRoot
        :open="open"
        :position="position"
        :initial-focus="initialFocus"
        :return-focus="returnFocus"
        :is-sheet-on-phone="position !== 'pane'"
        :suspended="suspended"
        :appears="appears"
        :leaves-focus="leavesFocus"
        @close="emit('close')"
    >
        <Scrim @close="emit('close')" />
        <DialogPanel
            :size="size"
            :label="title"
            :header="header || !!$slots.header"
            class="mx-4"
            :class="{
                'max-[759px]:!m-0 max-[759px]:!h-full max-[759px]:!max-h-full max-[759px]:!rounded-none': fillsPhone,
            }"
        >
            <template v-if="header || $slots.header" #header>
                <DialogHeader :title="title" @close="emit('close')">
                    <template v-if="$slots.header" #default><slot name="header" /></template>
                </DialogHeader>
            </template>
            <template v-if="$slots.description" #description><slot name="description" /></template>
            <DialogBody :height="bodyHeight" :class="{ 'max-[759px]:!h-auto max-[759px]:!flex-1': fillsPhone }">
                <slot />
            </DialogBody>
            <template v-if="$slots.footer">
                <DialogFooter>
                    <template v-if="$slots.secondary" #secondary><slot name="secondary" /></template>
                    <slot name="footer" />
                </DialogFooter>
            </template>
        </DialogPanel>
    </DialogRoot>
</template>
