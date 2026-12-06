<script setup lang="ts">
import AlertDialog from "@components/dialog/AlertDialog.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import DialogContent from "@components/dialog/DialogContent.vue";
import Scrim from "@components/dialog/Scrim.vue";

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        alertDescription?: string;
        size?: "sm" | "md" | "lg";
        position?: "top-64" | "top-72" | "pane";
        header?: boolean;
        flush?: boolean;
        initialFocus?: string;
        returnFocus?: HTMLElement;
        mobileSheet?: boolean;
        suspended?: boolean;
    }>(),
    {
        size: "md",
        position: "top-64",
        header: true,
        flush: false,
        initialFocus: undefined,
        returnFocus: undefined,
        mobileSheet: false,
        suspended: false,
    },
);

const emit = defineEmits<{ close: [] }>();

defineSlots<{
    description?: () => unknown;
    mark?: () => unknown;
    header?: (scope: { titleId: string }) => unknown;
    default?: () => unknown;
    secondary?: () => unknown;
    footer?: () => unknown;
}>();

</script>

<template>
    <AlertDialog v-if="alertDescription !== undefined" :open="open" :title="title" :description="alertDescription"
        :initial-focus="initialFocus" @close="emit('close')">
        <template #mark><slot name="mark" /></template>
        <template #footer><slot name="footer" /></template>
    </AlertDialog>
    <DialogRoot v-else :open="open" :position="position" :initial-focus="initialFocus" :return-focus="returnFocus" :mobile-sheet="mobileSheet" :suspended="suspended" @close="emit('close')">
                <Scrim
                    class="starting:opacity-0 transition duration-(--duration-pop) motion-reduce:transition-none"
                    @close="emit('close')"
                />
                <DialogContent
                    :title="title"
                    :size="size"
                    :header="header"
                    :flush="flush"
                    class="mx-4 transition duration-(--duration-pop) ease-journal starting:translate-y-1 starting:opacity-0 motion-reduce:transition-none"
                    :class="{
                        'max-[759px]:mx-0 max-[759px]:w-full max-[759px]:rounded-b-none max-[759px]:pb-[env(safe-area-inset-bottom)]':
                            mobileSheet,
                    }"
                    @close="emit('close')"
                >
                    <template v-if="$slots.description" #description><slot name="description" /></template>
                    <template v-if="$slots.header" #header="{ titleId }">
                        <slot name="header" :title-id="titleId" />
                    </template>
                    <slot />
                    <template v-if="$slots.secondary" #secondary>
                        <slot name="secondary" />
                    </template>
                    <template v-if="$slots.footer" #footer>
                        <slot name="footer" />
                    </template>
                </DialogContent>
    </DialogRoot>
</template>
