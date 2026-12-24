<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * One line of a section on a page: an icon, a name with its marks beside it and a few words under it, and what stands at
 * its end, which moves under the words where there is no room. With an address the whole line is a link.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
    icon?: IconName | null;
    line?: string | null;
    href?: string | null;
    code?: boolean;
}>();

const LINK =
    "outline-none after:absolute after:inset-0 after:rounded-control focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-focus";
</script>

<template>
    <li
        class="relative flex min-h-11.5 flex-wrap items-center gap-x-3 gap-y-1.5 border-t border-line py-1.5 first:border-t-0"
        :class="{ 'hover:bg-hover': href }"
        data-section-line
    >
        <template v-if="icon"><Icon :name="icon" :size="16" class="flex-none text-text-3" /></template>
        <div class="min-w-32 flex-1">
            <div class="flex flex-wrap items-center gap-x-2.5">
                <component
                    :is="href ? Link : 'span'"
                    :href="href ?? undefined"
                    class="min-w-0 wrap-anywhere text-text"
                    :class="[code ? 'font-mono text-small' : 'text-field font-medium', href && LINK]"
                    data-section-line-name
                >
                    {{ name }}
                </component>
                <slot name="marks" />
            </div>
            <template v-if="line">
                <p class="m-0 text-small wrap-anywhere text-pretty text-text-3">{{ line }}</p>
            </template>
            <slot name="under" />
        </div>
        <template v-if="$slots.default">
            <div class="relative z-1 flex max-w-full flex-wrap items-center gap-x-3 gap-y-1.5 empty:hidden">
                <slot />
            </div>
        </template>
    </li>
</template>
