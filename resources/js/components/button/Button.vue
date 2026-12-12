<script setup lang="ts">
import type { UrlMethodPair } from "@inertiajs/core";
import { Link } from "@inertiajs/vue3";
import { isDifferentSite as isOtherSiteAddress } from "@shared/externalSite";
import { computed } from "vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A text action: ghost, bordered, primary, danger, icon or word, in md or sm size, or a card that fills its width.
 * A pending button keeps its width and shows a spinner, and a disabled one takes no pointer, so its reason goes on a
 * Tooltip around it.
 */
const props = withDefaults(
    defineProps<{
        variant?: "ghost" | "bordered" | "primary" | "danger" | "danger-solid" | "icon" | "word" | "card" | "bare";
        size?: "sm" | "md" | "small" | "normal" | "large";
        type?: "button" | "submit";
        href?: string | UrlMethodPair;
        pending?: boolean;
        disabled?: boolean;
        pressed?: boolean;
    }>(),
    {
        variant: "ghost",
        size: "md",
        type: "button",
        href: undefined,
        pending: false,
        disabled: false,
        pressed: undefined,
    },
);

const look = computed(() => {
    if (props.pressed) {
        return "border-border-3 bg-sel text-text";
    }

    return {
        ghost: "border-transparent text-text-2 hover:bg-hover hover:text-text",
        bordered: "border-border-2 bg-bg text-text hover:bg-hover",
        primary: "border-brand bg-brand text-on-brand hover:brightness-112",
        danger: "border-[color-mix(in_srgb,var(--danger)_55%,var(--border-2))] text-danger hover:bg-[color-mix(in_srgb,var(--danger)_12%,transparent)]",
        "danger-solid": "border-danger bg-danger text-on-danger hover:brightness-112",
        icon: "size-6 justify-center border-transparent p-0 text-text-3 hover:bg-[color-mix(in_srgb,var(--border-3)_70%,transparent)] hover:text-text",
        word: "h-5 border-transparent px-1 text-badge text-text-3 hover:text-text",
        card: "",
        bare: "",
    }[props.variant];
});

const hasDeclaredSize = computed(() => props.variant === "icon" || props.variant === "word");

const height = computed(() =>
    hasDeclaredSize.value
        ? ""
        : {
              sm: "h-6 px-[9px] text-small",
              small: "h-6 px-[9px] text-small",
              md: "h-7 px-[11px] text-field",
              normal: "h-7 px-[11px] text-field",
              large: "h-9 px-3.5 text-card",
          }[props.size],
);

// A bare button and a card lay out their own content.
const frameClasses = computed(() => {
    if (props.variant === "bare") return "";

    return props.variant === "card"
        ? "flex w-full cursor-pointer items-center gap-2.5 rounded-field border border-border-2 px-2.5 py-1.5 text-left text-text hover:border-border-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-45"
        : null;
});

const isInactive = computed(() => props.disabled || props.pending);

// A route object or an address of this journal is a page of the app, visited by Inertia; another site's address
// opens in a new tab.
const isDifferentSite = computed(() => isOtherSiteAddress(props.href));
const tag = computed(() => {
    if (props.href === undefined) return "button";

    return isDifferentSite.value ? "a" : Link;
});
</script>

<template>
    <component
        :is="tag"
        :href="href"
        :target="isDifferentSite ? '_blank' : undefined"
        :rel="isDifferentSite ? 'noopener noreferrer' : undefined"
        :type="href ? undefined : type"
        :disabled="href ? undefined : isInactive"
        :aria-busy="pending || undefined"
        :aria-pressed="pressed"
        :class="
            frameClasses !== null
                ? frameClasses || undefined
                : [
                      'relative inline-flex items-center gap-1.5 rounded-button border whitespace-nowrap transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus disabled:pointer-events-none disabled:opacity-45',
                      look,
                      height,
                  ]
        "
    >
        <template v-if="frameClasses !== null">
            <slot name="icon" />
            <slot />
        </template>
        <template v-else>
            <span
                :class="[{ invisible: pending }, variant === 'word' ? 'gap-1' : 'gap-1.5']"
                class="inline-flex items-center"
            >
                <slot name="icon" />
                <slot />
            </span>
        </template>
        <template v-if="pending">
            <Spinner class="absolute inset-0 m-auto" />
        </template>
    </component>
</template>
