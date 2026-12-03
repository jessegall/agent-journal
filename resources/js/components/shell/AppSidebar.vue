<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { watch } from "vue";
import Logo from "@/components/library/Logo.vue";
import Sheet from "@/components/library/Sheet.vue";
import { useSidebar } from "@/composables/useSidebar";
import { useAppContext } from "@/framework/appContext";
import NavigationList from "./NavigationList.vue";

/**
 * The navigation sidebar: 216 px wide with the brand row, the pages with the current page marked, and the version that
 * runs here in faint small text at the bottom (the tag on main, the commit elsewhere), collapsing to a 56 px rail of icons. On a phone it is not drawn; the topbar button opens the same navigation in a Sheet, which
 * closes when a page is chosen.
 */
const page = usePage();
const { installation } = useAppContext();
const { isMini, isOpenOnPhone, closeOnPhone } = useSidebar();

watch(() => page.url, closeOnPhone);
</script>

<template>
    <aside
        class="relative z-100 flex shrink-0 flex-col border-r border-border bg-side pt-3 pb-3 max-[760px]:hidden"
        :class="isMini ? 'w-14' : 'w-54'"
    >
        <div
            class="flex items-center gap-2 overflow-hidden px-4 pt-0.5 pb-3.5 font-semibold whitespace-nowrap text-text"
            :class="{ 'justify-center px-0': isMini }"
            :title="`Agent journal ${installation.version}`"
        >
            <Logo />
            <template v-if="!isMini">
                <span>{{ installation.name }}</span>
            </template>
        </div>
        <NavigationList :is-mini="isMini" />
        <template v-if="!isMini">
            <p class="mt-auto truncate px-4 pt-3 font-mono text-[11px] text-text-3 opacity-60" data-installed-version>
                {{ installation.version }}
            </p>
        </template>
    </aside>
    <Sheet :is-open="isOpenOnPhone" title="Pages" @close="closeOnPhone">
        <template v-if="isOpenOnPhone">
            <div class="flex flex-col">
                <NavigationList :is-mini="false" />
            </div>
        </template>
    </Sheet>
</template>
