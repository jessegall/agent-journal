<script setup lang="ts">
import type { UrlMethodPair } from "@inertiajs/core";
import { Link } from "@inertiajs/vue3";
import { isDifferentSite } from "@shared/externalSite";
import { computed } from "vue";

/**
 * An action that reads as part of the text: a button when it acts, an Inertia link to a page of the journal, or a
 * plain anchor to another site, which opens in a new tab, or to a place on this page. Inline is underlined; quiet is small, muted and darkens.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        variant?: "inline" | "quiet";
        href?: string | UrlMethodPair;
    }>(),
    {
        variant: "inline",
        href: undefined,
    },
);

// ----------[ Computed ]----------

const isJournalPage = computed(
    () => !isDifferentSite(props.href) && !(typeof props.href === "string" && props.href.startsWith("#")),
);

const opensNewTab = computed(() => isDifferentSite(props.href));

const tag = computed(() => {
    if (!props.href) {
        return "button";
    }

    return isJournalPage.value ? Link : "a";
});
</script>

<template>
    <component
        :is="tag"
        :href="href"
        :type="href ? undefined : 'button'"
        :target="opensNewTab ? '_blank' : undefined"
        :rel="opensNewTab ? 'noopener noreferrer' : undefined"
        class="inline cursor-pointer underline decoration-border-3 underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
        :class="variant === 'quiet' ? 'text-badge text-text-3 hover:text-text-2' : 'text-text'"
    >
        <slot />
    </component>
</template>
