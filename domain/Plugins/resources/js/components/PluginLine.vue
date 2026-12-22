<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * One line of a list on a page of the plugins: an icon, a name with a few words under it, and what stands at its end.
 * With an address its name opens that page.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    name: string;
    line?: string;
    href?: string;
    code?: boolean;
}>();
</script>

<template>
    <li
        class="flex min-h-11.5 flex-wrap items-center gap-x-3 gap-y-1.5 border-t border-line py-1.5 first:border-t-0"
        data-plugin-line
    >
        <Icon :name="icon" :size="16" class="flex-none text-text-3" />
        <component
            :is="href ? Link : 'div'"
            :href="href"
            class="min-w-32 flex-1 rounded-control outline-none focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
        >
            <span
                class="block wrap-anywhere text-text"
                :class="code ? 'font-mono text-small' : 'text-field font-medium'"
                data-plugin-line-name
            >
                {{ name }}
            </span>
            <template v-if="line">
                <span class="block text-small wrap-anywhere text-text-3">{{ line }}</span>
            </template>
            <slot name="under" />
        </component>
        <slot />
    </li>
</template>
