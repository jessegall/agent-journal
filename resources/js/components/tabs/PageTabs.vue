<script setup lang="ts">
import { computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";

/**
 * The pages that belong together, such as a project and its dashboards, each a link. Past four, the others are in a menu.
 */

// ----------[ Types ]----------

type PageTab = { label: string; href: string; isOpen?: boolean; asks?: boolean };

// ----------[ Setup ]----------

const props = defineProps<{
    tabs: readonly PageTab[];
    label: string;
}>();

const MOST_SHOWN = 4;

// ----------[ Computed ]----------

const shown = computed(() => {
    const first = props.tabs.slice(0, MOST_SHOWN);
    const open = props.tabs.find((tab) => tab.isOpen);

    return open === undefined || first.includes(open) ? first : [...first.slice(0, -1), open];
});

const hidden = computed(() => props.tabs.filter((tab) => !shown.value.includes(tab)));
</script>

<template>
    <nav class="flex min-w-0 items-center gap-1 overflow-x-auto" :aria-label="label" data-page-tabs>
        <template v-for="tab in shown" :key="tab.href">
            <Link
                :href="tab.href"
                :aria-current="tab.isOpen ? 'page' : undefined"
                class="flex h-7 flex-none items-center rounded-control px-2.5 text-body font-medium whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:h-9"
                :class="tab.isOpen ? 'bg-sel text-text' : 'text-text-2 hover:bg-hover hover:text-text'"
            >
                {{ tab.label }}
                <template v-if="tab.asks">
                    <span
                        class="ml-1.5 flex size-3.5 items-center justify-center rounded-full bg-brand text-meta leading-none text-on-brand"
                        data-tab-asks
                    >
                        !
                    </span>
                </template>
            </Link>
        </template>
        <template v-if="hidden.length > 0">
            <Menu :label="translate('core.frontend.tabs.more', { count: hidden.length })" align="left">
                <template v-for="tab in hidden" :key="tab.href">
                    <MenuItem @click="router.visit(tab.href)">{{ tab.label }}</MenuItem>
                </template>
            </Menu>
        </template>
    </nav>
</template>
