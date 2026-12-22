<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, useId } from "vue";
import type { ButtonProps } from "@components/button/buttonProps";
import Spinner from "@components/feedback/Spinner.vue";
import { isDifferentSite } from "@shared/externalSite";
import { CONTROL_ATTRIBUTE, pressedControlRegistry } from "@/framework/pressedControls";

/**
 * A button without a look, which every other button stands on. With an address it is a link: a page of the journal opens
 * in place and another site in a new tab. While the request its press sent is on its way, it shows its spinner and takes
 * no second press. A button with a pending label draws both itself.
 */

// ----------[ Setup ]----------

const props = withDefaults(defineProps<ButtonProps>(), {
    type: "button",
    href: undefined,
});

// ----------[ Composables ]----------

const CONTROL_KEY = useId();

// ----------[ Computed ]----------

const isBusy = computed(() => props.pending || pressedControlRegistry.isBusy(CONTROL_KEY));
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
        :disabled="href === undefined ? disabled || isBusy : undefined"
        :aria-busy="isBusy || undefined"
        :aria-disabled="href !== undefined && isBusy ? true : undefined"
        :class="{ 'pointer-events-none': isBusy }"
        :[CONTROL_ATTRIBUTE]="CONTROL_KEY"
    >
        <slot :is-busy="isBusy" />
        <template v-if="isBusy && !pendingLabel">
            <Spinner class="absolute inset-0 m-auto" />
        </template>
    </component>
</template>
