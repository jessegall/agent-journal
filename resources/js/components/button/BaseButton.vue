<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import type { ButtonProps } from "@components/button/buttonProps";
import Spinner from "@components/feedback/Spinner.vue";
import { isDifferentSite } from "@shared/externalSite";

/**
 * A button without a look, which every other button stands on. With an address it is a link: a page of the journal opens
 * in place and another site in a new tab.
 */

// ----------[ Setup ]----------

const props = withDefaults(defineProps<ButtonProps>(), {
    type: "button",
    href: undefined,
});

// ----------[ Computed ]----------

const isOutside = computed(() => isDifferentSite(props.href));

const tag = computed(() => {
    if (props.href === undefined) return "button";
    if (props.download) return "a";

    return isOutside.value ? "a" : Link;
});
</script>

<template>
    <component
        :is="tag"
        :href="href"
        :download="download || undefined"
        :target="isOutside ? '_blank' : undefined"
        :rel="isOutside ? 'noopener noreferrer' : undefined"
        :type="href === undefined ? type : undefined"
        :disabled="href === undefined ? disabled || pending : undefined"
        :aria-busy="pending || undefined"
    >
        <slot />
        <template v-if="pending">
            <Spinner class="absolute inset-0 m-auto" />
        </template>
    </component>
</template>
