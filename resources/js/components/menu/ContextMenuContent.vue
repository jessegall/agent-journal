<script setup lang="ts">
import MenuLoadingRows from "@components/menu/MenuLoadingRows.vue";
import { usePage } from "@inertiajs/vue3";
import { computed, shallowRef, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { MenuData, MenuItemData, ShellData } from "@/generated/types/core";
import { isItemShown } from "@shared/menuActions";
import { useMenuHost } from "@shared/useContextMenu";

/**
 * What the shell's context menu shows, in a menu or in a sheet: the groups of the open menu, or a line while it is read,
 * when it is empty or unavailable, and Retry when the read failed.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        inSheet?: boolean;
    }>(),
    {
        inSheet: false,
    },
);

const emit = defineEmits<{
    choose: [item: MenuItemData];
}>();

// ----------[ State ]----------

const drilled = shallowRef<MenuItemData | null>(null);

// ----------[ Composables ]----------

const host = useMenuHost();
const page = usePage<{ shell?: ShellData }>();

// ----------[ Computed ]----------

const texts = computed(() => page.props.shell?.menu ?? null);
const hasItems = computed(() => shownMenu.value?.groups.some((group) => group.items.length > 0) ?? false);
const shownMenu = computed(() => shownMenuOf(host.menu.value));

const choices = computed(() => {
    const parent = drilled.value;
    const menu = shownMenu.value;

    return parent === null || menu === null ? null : { ...menu, groups: [{ key: parent.key, items: parent.items }] };
});

const shownCase = computed(() => {
    if (host.status.value === "ready" && choices.value) return "choices";
    if (host.status.value === "ready") return hasItems.value ? "menu" : "empty";

    return host.status.value;
});

const statusText = computed(() => {
    if (shownCase.value === "unavailable") return texts.value?.unavailable;

    return texts.value?.empty;
});

// ----------[ Watchers ]----------

watch(host.menu, () => (drilled.value = null));

// ----------[ Methods ]----------

function shownMenuOf(menu: MenuData | null): MenuData | null {
    const binding = host.opened.value?.binding;

    if (menu === null || binding === undefined) return menu;

    return {
        ...menu,
        groups: menu.groups.map((group) => ({
            ...group,
            items: group.items.filter((item) => isItemShown(item, binding)),
        })),
    };
}
</script>

<template>
    <SwitchCase :value="shownCase">
        <template #menu>
            <MenuDataGroups
                :menu="shownMenu!"
                :drills-down="props.inSheet"
                @choose="emit('choose', $event)"
                @drill="drilled = $event"
            />
        </template>
        <template #choices>
            <GhostButton data-menu-back @click="drilled = null">{{ texts?.back }}</GhostButton>
            <MenuDataGroups :menu="choices!" drills-down @choose="emit('choose', $event)" />
        </template>
        <template #loading>
            <MenuLoadingRows :label="texts?.loading ?? ''" />
        </template>
        <template #failed>
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-failed>{{ texts?.failed }}</p>
            <div class="flex justify-end px-1.5 pb-1.5">
                <GhostButton data-context-retry @click="host.read">{{ page.props.shell?.retry }}</GhostButton>
            </div>
        </template>
        <template #default>
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-status>{{ statusText }}</p>
        </template>
    </SwitchCase>
</template>
