<script setup lang="ts">
import { computed } from "vue";
import { useAppContext } from "@/framework/appContext";
import SidebarItem from "./SidebarItem.vue";
import { translate } from "@shared/translate";

/**
 * The navigation the server merged for this user, in its order with a faint line between its sections: the pages, then the bottom
 * items in their own region, with the current page marked. The sidebar draws it, and the phone's sheet draws it again.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini: boolean;
}>();

// ----------[ Composables ]----------

const { navigation, navigationCurrent } = useAppContext();

// ----------[ Computed ]----------

const currentKey = computed(() => navigationCurrent.value?.at(-1) ?? null);
const sidebarItems = computed(() => (navigation.value?.items ?? []).filter((root) => root.isInSidebar));
const mainItems = computed(() => sidebarItems.value.filter((root) => !root.isAtBottom));
const bottomItems = computed(() => sidebarItems.value.filter((root) => root.isAtBottom));

// ----------[ Methods ]----------

function startsSection(index: number): boolean {
    return index > 0 && mainItems.value[index].group !== mainItems.value[index - 1].group;
}
</script>

<template>
    <nav
        class="flex min-h-0 flex-1 [scrollbar-width:none] flex-col gap-px overflow-y-auto px-2"
        :aria-label="translate('core.frontend.shell.navigation_list.pages')"
    >
        <template v-for="(item, index) in mainItems" :key="item.key">
            <template v-if="startsSection(index)">
                <div class="mx-2 my-1.5 border-t border-line" data-navigation-section />
            </template>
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
