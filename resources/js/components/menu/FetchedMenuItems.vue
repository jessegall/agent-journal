<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, onMounted, ref, useTemplateRef } from "vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import MenuLoadingItems from "@components/menu/MenuLoadingItems.vue";
import MenuNotice from "@components/menu/MenuNotice.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import { useMenuHost } from "@shared/useContextMenu";
import { useFetchedMenu } from "@shared/useFetchedMenu";
import { useHostedPageActions } from "@shared/usePageActions";
import type { MenuItemData } from "@/generated/types/core";

/**
 * The items of a menu the server sends when its place opens, such as a submenu, with a search over them when it has a label.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: string;
    searchLabel?: string;
}>();

const emit = defineEmits<{
    chosen: [];
}>();

// ----------[ State ]----------

const words = ref("");
const root = useTemplateRef<HTMLElement>("root");

// ----------[ Composables ]----------

const host = useMenuHost();
const pageActions = useHostedPageActions();
const page = usePage();
const { menu, status, read } = useFetchedMenu(() => props.mark);

// ----------[ Computed ]----------

const texts = computed(() => page.props.shell.menu);

const found = computed(() => {
    const wanted = words.value.trim().toLowerCase();

    if (!menu.value) return null;

    return {
        ...menu.value,
        groups: menu.value.groups.map((group) => ({
            ...group,
            items: group.items.filter((item) => item.label.toLowerCase().includes(wanted)),
        })),
    };
});

// ----------[ Lifecycle ]----------

onMounted(read);

// ----------[ Methods ]----------

function choose(item: MenuItemData): void {
    if (!root.value) return;

    host.run(item, root.value, pageActions, host.bindingOf(props.mark));
    emit("chosen");
}
</script>

<template>
    <div ref="root" class="flex min-w-70 flex-col" data-fetched-menu>
        <template v-if="searchLabel"><MenuSearch v-model="words" :label="searchLabel" /></template>
        <template v-if="status === 'loading'"><MenuLoadingItems :label="texts.loading" /></template>
        <template v-else-if="status === 'failed' || !found">
            <MenuNotice :text="texts.failed" :retry-label="page.props.shell.retry" @retry="read" />
        </template>
        <template v-else>
            <div class="flex max-h-60 flex-col overflow-y-auto"><MenuDataGroups :menu="found" @choose="choose" /></div>
        </template>
    </div>
</template>
