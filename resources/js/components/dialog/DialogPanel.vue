<script setup lang="ts">
import { provide, useId } from "vue";
import { dialogTitleIdKey } from "@components/display/dialogTitleId";
import DialogDescription from "@components/dialog/DialogDescription.vue";

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        size: "xs" | "sm" | "md" | "lg";
        label: string;
        header?: boolean;
        role?: "dialog" | "alertdialog";
        described?: boolean;
    }>(),
    {
        header: false,
        role: "dialog",
        described: false,
    },
);

// ----------[ Composables ]----------

const titleId = useId();
const descriptionId = useId();

// ----------[ Lifecycle ]----------

provide(dialogTitleIdKey, titleId);
</script>
<template>
    <div
        :role="role"
        aria-modal="true"
        tabindex="-1"
        :aria-label="label"
        :aria-labelledby="header ? titleId : undefined"
        :aria-describedby="described || $slots.description ? descriptionId : undefined"
        class="dialog-box relative z-(--z-dialog) flex max-h-[calc(100%-128px)] w-full flex-col overflow-hidden rounded-composer border border-border-2 bg-raised shadow-(--shadow-window) outline-none max-[759px]:max-h-[calc(100%-64px)]"
        :class="{ xs: 'max-w-110', sm: 'max-w-115', md: 'max-w-150', lg: 'max-w-170' }[size]"
    >
        <slot name="header" :title-id="titleId" :description-id="descriptionId" />
        <template v-if="$slots.description">
            <DialogDescription :id="descriptionId" class="px-4 pt-3"><slot name="description" /></DialogDescription>
        </template>
        <slot />
    </div>
</template>
