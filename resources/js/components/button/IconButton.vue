<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, type VNode } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Tooltip from "@components/display/Tooltip.vue";

/**
 * Renders its default slot as it is, with no tooltip around it and nothing to describe it; its one button is the
 * root, so a parent that anchors to the icon button gets the button's element.
 */
const PlainSlot = (
    _props: unknown,
    { slots }: { slots: { default?: (scope: { describedBy: undefined }) => VNode[] } },
) => slots.default?.({ describedBy: undefined })[0];

/**
 * An icon-only action: its required label is the aria-label and the tooltip's text; a close icon says it all and shows
 * no tooltip unless `tooltip` asks for one, and `tooltip` off hides any other's. md, sm and xs sizes, `dense` for the topbar's smaller icon, a badge slot, and
 * haspopup for a menu or dialog trigger. Given an href it is a link to that journal page.
 */
const props = withDefaults(
    defineProps<{
        icon: IconName;
        label: string;
        size?: "md" | "sm" | "xs";
        dense?: boolean;
        pressed?: boolean;
        disabled?: boolean;
        haspopup?: "menu" | "dialog";
        expanded?: boolean;
        tooltip?: boolean;
        href?: string;
    }>(),
    {
        size: "md",
        dense: false,
        pressed: undefined,
        disabled: false,
        haspopup: undefined,
        expanded: undefined,
        tooltip: undefined,
    },
);

defineOptions({ inheritAttrs: false });

const hasTooltip = computed(() => props.tooltip ?? props.icon !== "close");
const iconSize = computed(() => (props.size === "xs" || props.dense ? "sm" : "md"));
</script>

<template>
    <component :is="hasTooltip ? Tooltip : PlainSlot" :text="label">
        <template #default="{ describedBy }">
            <component
                :is="href === undefined ? 'button' : Link"
                v-bind="$attrs"
                :href="href"
                :type="href === undefined ? 'button' : undefined"
                :aria-label="label"
                :aria-describedby="describedBy"
                :aria-pressed="pressed"
                :aria-haspopup="haspopup"
                :aria-expanded="expanded"
                :disabled="disabled"
                class="relative inline-flex shrink-0 items-center justify-center rounded-control transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus disabled:pointer-events-none disabled:opacity-40"
                :class="[
                    { md: 'size-6.5', sm: 'size-5', xs: 'size-4.5' }[size],
                    pressed ? 'bg-sel text-text' : 'text-text-3 hover:bg-hover hover:text-text',
                ]"
            >
                <Icon :name="icon" :size="iconSize" />
                <slot name="badge" />
            </component>
        </template>
    </component>
</template>
