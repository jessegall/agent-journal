<script setup lang="ts">
import { computed } from "vue";
import { useAppContext } from "@/framework/appContext";
import SidebarItem from "./SidebarItem.vue";
import { translate } from "@shared/translate";

/**
 * The navigation the server merged for this user, in its order with room between its sections: first what the slot gives,
 * then the pages, and the bottom items in their own region. The sidebar draws it, and the phone's sheet draws it again.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini: boolean;
}>();

// ----------[ Composables ]----------

const { navigation, navigationCurrent } = useAppContext();

// ----------[ Computed ]----------

const currentKey = computed(() => navigationCurrent.value.at(-1) ?? null);
const sidebarItems = computed(() => navigation.value.items.filter((root) => root.isInSidebar));
const mainItems = computed(() => sidebarItems.value.filter((root) => !root.isAtBottom));
const bottomItems = computed(() => sidebarItems.value.filter((root) => root.isAtBottom));

// ----------[ Methods ]----------

function startsSection(index: number): boolean {
    return index > 0 && mainItems.value[index].group !== mainItems.value[index - 1].group;
}
</script>

<template>
    <nav
        class="flex min-h-0 flex-1 [scrollbar-width:none] flex-col gap-px overflow-y-auto px-2 pt-1 pb-2 max-[760px]:gap-0 max-[760px]:px-1.5 max-[760px]:pb-5 max-[760px]:mask-t-from-[calc(100%-36px)]"
        :aria-label="translate('core.frontend.shell.navigation_list.pages')"
    >
        <slot />
        <template v-for="(item, index) in mainItems" :key="item.key">
            <template v-if="startsSection(index)">
                <div class="h-[13px] flex-none max-[760px]:h-2" data-navigation-section />
            </template>
            <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="0" />
        </template>
    </nav>
    <template v-if="bottomItems.length > 0">
        <nav
            class="flex flex-none flex-col gap-px px-2 pt-1.5 max-[760px]:gap-0 max-[760px]:px-1.5"
            :aria-label="translate('core.frontend.shell.navigation_list.more_pages')"
        >
            <template v-for="item in bottomItems" :key="item.key">
                <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="0" />
            </template>
        </nav>
    </template>
</template>
