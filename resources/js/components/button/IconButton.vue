<script setup lang="ts">
import { computed, type VNode } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ShownIconName } from "@components/icon/Icon.vue";
import Tooltip from "@components/display/Tooltip.vue";

/**
 * Renders its default slot as it is, with no tooltip around it and nothing to describe it; its one button is the
 * root, so a parent that anchors to the icon button gets the button's element.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        icon: ShownIconName;
        label: string;
        size?: "lg" | "md" | "sm" | "xs";
        dense?: boolean;
        round?: boolean;
        pressed?: boolean;
        disabled?: boolean;
        haspopup?: "menu" | "dialog";
        expanded?: boolean;
        tooltip?: boolean;
        tooltipText?: string;
        shortcut?: string;
        busy?: boolean;
        strong?: boolean;
        href?: string;
        iconSize?: number;
        bold?: boolean;
    }>(),
    {
        size: "md",
        dense: false,
        round: false,
        pressed: undefined,
        disabled: false,
        haspopup: undefined,
        expanded: undefined,
        tooltip: undefined,
        tooltipText: undefined,
        shortcut: undefined,
        busy: false,
        strong: false,
        iconSize: undefined,
        bold: false,
    },
);

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const hasTooltip = computed(() => !props.busy && (props.tooltip ?? props.icon !== "close"));

const shownIconSize = computed(() => {
    if (props.iconSize !== undefined) return props.iconSize;

    if (props.size === "lg") return 16;

    return props.size === "xs" || props.dense ? "sm" : "md";
});

const look = computed(() => {
    if (props.pressed) return "bg-sel text-text";

    return props.strong ? "text-text hover:bg-hover" : "text-text-3 hover:bg-hover hover:text-text";
});

// ----------[ Methods ]----------

const PlainSlot = (
    _props: unknown,
    { slots }: { slots: { default?: (scope: { describedBy: undefined }) => VNode[] } },
) => slots.default?.({ describedBy: undefined })[0];
</script>

<template>
    <component :is="hasTooltip ? Tooltip : PlainSlot" :text="tooltipText ?? label" :shortcut="shortcut">
        <template #default="{ describedBy }">
            <BaseButton
                v-bind="$attrs"
                :href="href"
                :aria-label="label"
                :aria-describedby="describedBy"
                :aria-pressed="pressed"
                :aria-haspopup="haspopup"
                :aria-expanded="expanded"
                :pending="busy"
                :disabled="disabled"
                class="relative inline-flex shrink-0 items-center justify-center transition-colors aria-expanded:bg-sel aria-expanded:text-text duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus disabled:pointer-events-none disabled:opacity-40"
                :class="[
                    round ? 'rounded-full' : 'rounded-control',
                    {
                        lg: `size-7 pointer-coarse:before:absolute pointer-coarse:before:-inset-2 pointer-coarse:before:content-['']`,
                        md: 'size-6.5',
                        sm: 'size-5',
                        xs: 'size-4.5',
                    }[size],
                    look,
                ]"
            >
                <template #default="{ isBusy }">
                    <Icon :name="icon" :size="shownIconSize" :bold="bold" :class="{ invisible: isBusy }" />
                    <slot name="badge" />
                </template>
            </BaseButton>
        </template>
    </component>
</template>
