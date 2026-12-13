<script setup lang="ts">
import { computed } from "vue";
import { useAppContext } from "@/framework/appContext";
import SidebarItem from "./SidebarItem.vue";
import { translate } from "@shared/translate";

/**
 * The navigation the server merged for this user, in its order and without group heads: the pages, then the bottom
 * items in their own region, with the current page marked. The sidebar draws it, and the phone's sheet draws it again.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini: boolean;
}>();

// ----------[ Composables ]----------

const { navigation } = useAppContext();

// ----------[ Computed ]----------

const currentKey = computed(() => navigation.value?.current.at(-1) ?? null);
const sidebarItems = computed(() => (navigation.value?.items ?? []).filter((root) => root.isInSidebar));
const mainItems = computed(() => sidebarItems.value.filter((root) => !root.isAtBottom));
const bottomItems = computed(() => sidebarItems.value.filter((root) => root.isAtBottom));
</script>

<template>
    <nav
        class="flex min-h-0 flex-1 [scrollbar-width:none] flex-col gap-px overflow-y-auto px-2"
        :aria-label="translate('core.frontend.shell.navigation_list.pages')"
    >
        <template v-for="item in mainItems" :key="item.key">
            <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="0" />
        </template>
    </nav>
    <template v-if="bottomItems.length > 0">
        <nav
            class="flex shrink-0 flex-col gap-px border-t border-border px-2 pt-1.5"
            :aria-label="translate('core.frontend.shell.navigation_list.more_pages')"
        >
            <template v-for="item in bottomItems" :key="item.key">
                <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="0" />
            </template>
        </nav>
    </template>
</template>
