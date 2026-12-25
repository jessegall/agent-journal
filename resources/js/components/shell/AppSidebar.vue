<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Sheet from "@components/dialog/Sheet.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useSidebar } from "@/composables/useSidebar";
import type { ShellData } from "@/generated/types/all";
import { sectionsFor } from "@layouts/domainSections";
import { keyLabel } from "@shared/keyLabel";
import { translate } from "@shared/translate";
import ConnectionIndicator from "./ConnectionIndicator.vue";
import JournalMenu from "./JournalMenu.vue";
import NavigationList from "./NavigationList.vue";
import SidebarRow from "./SidebarRow.vue";

/**
 * The sidebar beside every page: the name of the journal with its menu and the search at the top, the pages, and at the
 * foot what a domain adds and the button that folds it to a rail of icons. On a phone the same stands in a sheet.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    shell: ShellData;
}>();

const SEARCH_SHORTCUT = translate("core.frontend.shell.app_sidebar.search_shortcut");

// ----------[ State ]----------

const isMenuOpen = ref(false);
const isPhoneMenuOpen = ref(false);

// ----------[ Composables ]----------

const page = usePage();
const { isMini, isOpenOnPhone, closeOnPhone, toggle } = useSidebar();
const { isSearchOpen } = useShellOverlays();

// ----------[ Computed ]----------

const sections = computed(() => sectionsFor("shell", props.shell.menuOwners));
const footerSections = computed(() => sectionsFor("shell-footer", props.shell.menuOwners));
const searchHint = computed(() => `${props.shell.searchLabel}  ${keyLabel(SEARCH_SHORTCUT)}`);

// ----------[ Watchers ]----------

watch(
    () => page.url,
    () => {
        isMenuOpen.value = false;
        closeSheet();
    },
);

// ----------[ Methods ]----------

function closeSheet(): void {
    isPhoneMenuOpen.value = false;
    closeOnPhone();
}

function openSearch(): void {
    closeSheet();
    isSearchOpen.value = true;
}
</script>

<template>
    <aside
        :aria-label="translate('core.frontend.shell.app_sidebar.sidebar')"
        class="relative z-100 flex flex-none flex-col border-r border-border bg-side max-[760px]:hidden"
        :class="isMini ? 'w-12' : 'w-60'"
    >
        <header class="flex h-11 flex-none items-center gap-1 px-2" :class="{ 'justify-center': isMini }">
            <JournalMenu v-model:open="isMenuOpen" :shell="shell" :is-mini="isMini" />
            <template v-if="!isMini">
                <span class="ml-auto inline-flex">
                    <IconButton
                        round
                        size="lg"
                        icon="search"
                        :label="shell.searchLabel"
                        :shortcut="SEARCH_SHORTCUT"
                        haspopup="dialog"
                        data-search-button
                        @click="openSearch"
                    />
                </span>
            </template>
        </header>
        <NavigationList :is-mini="isMini">
            <template v-if="isMini">
                <SidebarRow
                    is-mini
                    icon="search"
                    :label="searchHint"
                    aria-haspopup="dialog"
                    data-search-button
                    @click="openSearch"
                />
            </template>
            <template v-for="(section, index) in sections" :key="index">
                <component :is="section" :is-mini="isMini" />
            </template>
        </NavigationList>
        <ConnectionIndicator :shell="shell" :is-mini="isMini" />
        <footer class="flex flex-none items-center gap-1" :class="isMini ? 'flex-col p-2' : 'h-11 px-2'">
            <template v-for="(section, index) in footerSections" :key="index">
                <component :is="section" :is-mini="isMini" />
            </template>
            <span class="inline-flex" :class="{ 'ml-auto': !isMini }">
                <IconButton
                    round
                    size="lg"
                    :icon="isMini ? 'sidebar-expand' : 'sidebar-collapse'"
                    :label="isMini ? shell.expandSidebar : shell.collapseSidebar"
                    @click="toggle"
                />
            </span>
        </footer>
    </aside>
    <Sheet :is-open="isOpenOnPhone" :label="shell.pagesLabel" @close="closeSheet">
        <template v-if="isOpenOnPhone">
            <div class="flex max-h-[80dvh] flex-col">
                <header class="flex h-13 flex-none items-center border-b border-line px-1.5">
                    <JournalMenu v-model:open="isPhoneMenuOpen" :shell="shell" />
                    <span class="mr-2 ml-auto inline-flex">
                        <IconButton
                            icon="search"
                            size="lg"
                            :label="shell.searchLabel"
                            haspopup="dialog"
                            data-search-button
                            @click="openSearch"
                        />
                    </span>
                </header>
                <NavigationList :is-mini="false">
                    <template v-for="(section, index) in sections" :key="index">
                        <component :is="section" @opened="closeSheet" />
                    </template>
                </NavigationList>
                <ConnectionIndicator :shell="shell" />
                <template v-if="footerSections.length > 0">
                    <footer class="flex h-13 flex-none items-center border-t border-line px-1.5">
                        <template v-for="(section, index) in footerSections" :key="index">
                            <component :is="section" @opened="closeSheet" />
                        </template>
                    </footer>
                </template>
            </div>
        </template>
    </Sheet>
</template>
