<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, type VNode } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Tooltip from "@components/display/Tooltip.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * Renders its default slot as it is, with no tooltip around it and nothing to describe it; its one button is the
 * root, so a parent that anchors to the icon button gets the button's element.
 */
const PlainSlot = (
    _props: unknown,
    { slots }: { slots: { default?: (scope: { describedBy: undefined }) => VNode[] } },
) => slots.default?.({ describedBy: undefined })[0];

/**
 * An icon-only action, or a link when it has an href. Its label is read aloud and shows as its tooltip, which a close
 * icon leaves out unless `tooltip` asks for it. `strong` marks the action that is ready; `busy` shows a spinner.
 */
const props = withDefaults(
    defineProps<{
        icon: IconName;
        label: string;
        size?: "lg" | "md" | "sm" | "xs";
        dense?: boolean;
        pressed?: boolean;
        disabled?: boolean;
        haspopup?: "menu" | "dialog";
        expanded?: boolean;
        tooltip?: boolean;
        busy?: boolean;
        strong?: boolean;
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
        busy: false,
        strong: false,
    },
);

defineOptions({ inheritAttrs: false });

const hasTooltip = computed(() => !props.busy && (props.tooltip ?? props.icon !== "close"));
const iconSize = computed(() => {
    if (props.size === "lg") return 24;

    return props.size === "xs" || props.dense ? "sm" : "md";
});
const look = computed(() => {
    if (props.pressed) return "bg-sel text-text";

    return props.strong ? "text-text hover:bg-hover" : "text-text-3 hover:bg-hover hover:text-text";
});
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
                :aria-busy="busy ? true : undefined"
                :disabled="disabled"
                class="relative inline-flex shrink-0 items-center justify-center rounded-control transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus disabled:pointer-events-none disabled:opacity-40"
                :class="[
                    {
                        lg: `size-7 pointer-coarse:before:absolute pointer-coarse:before:-inset-2 pointer-coarse:before:content-['']`,
                        md: 'size-6.5',
                        sm: 'size-5',
                        xs: 'size-4.5',
                    }[size],
                    look,
                    busy && 'pointer-events-none',
                ]"
            >
                <template v-if="busy">
                    <Spinner size="md" />
                </template>
                <template v-else>
                    <Icon :name="icon" :size="iconSize" />
                </template>
                <slot name="badge" />
            </component>
        </template>
    </component>
</template>
