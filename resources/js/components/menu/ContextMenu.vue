<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import type { LayoutMenuItemData, MenuRouteData } from "@shared/CoreTypes";
import { copyText } from "@shared/clipboard";
import { CONTEXT_DIALOG_EVENT, type ContextDialogDetail } from "@shared/contextMenu";
import { inertiaMethodOf } from "@shared/pageActions";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemSub from "@components/menu/MenuItemSub.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import MenuSkeleton from "@components/menu/MenuSkeleton.vue";
import { keepsBrowserMenu, surfaceOf, useContextMenu, type ContextSurface } from "@/composables/useContextMenu";

/**
 * The one context menu of the app: a right click, Shift+F10 or the menu key on a record surface opens the menu its
 * owner defines for that record, read from the server; a page item opens, an action is sent, a dialog item asks the
 * page for its dialog, a copy item copies the record's text, and an item with a question asks it first.
 */
const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");
const { surface, status, menu, read, close } = useContextMenu();
const asking = ref<LayoutMenuItemData | null>(null);

function openOn(opened: ContextSurface, left: number, top: number): void {
    asking.value = null;
    void read(opened);
    void menuPanel.value?.openAtPoint(left, top, opened.element);
}

/** A right click opens the record's menu; the browser's own menu shows only in text being edited. */
function openFromPointer(event: MouseEvent): void {
    if (keepsBrowserMenu(event)) return;

    event.preventDefault();
    const opened = surfaceOf(event);

    if (opened !== null) openOn(opened, event.clientX, event.clientY);
}

function openFromKeys(event: KeyboardEvent): void {
    const isMenuKey = event.key === "ContextMenu" || (event.key === "F10" && event.shiftKey);
    const opened = isMenuKey ? surfaceOf(event) : null;

    if (opened === null) return;

    event.preventDefault();
    const box = opened.element.getBoundingClientRect();
    openOn(opened, box.left, box.bottom);
}

function choose(item: LayoutMenuItemData): void {
    if (item.confirmation !== undefined && asking.value === null) {
        asking.value = item;

        return;
    }

    asking.value = null;
    run(item);
}

function run(item: LayoutMenuItemData): void {
    const operation = item.operation;
    const target = surface.value;

    if (operation.type === "route") {
        send(operation);
    } else if (operation.type === "dialog" && target !== null) {
        const detail: ContextDialogDetail = { key: operation.key, target };
        window.dispatchEvent(new CustomEvent(CONTEXT_DIALOG_EVENT, { detail }));
    } else if (target !== null) {
        void copyText(copiedTextOf(target));
    }
}

function send(route: MenuRouteData): void {
    router.visit(route.href, {
        method: inertiaMethodOf(route.method),
        preserveScroll: route.method !== "GET",
        preserveState: route.method !== "GET",
    });
}

/** The record's own text to copy: its marked copy part, else the whole surface. */
function copiedTextOf(target: ContextSurface): string {
    const source = target.element.querySelector<HTMLElement>("[data-context-copy]") ?? target.element;

    return source.innerText.trim();
}

onMounted(() => {
    document.addEventListener("contextmenu", openFromPointer);
    document.addEventListener("keydown", openFromKeys);
});

onBeforeUnmount(() => {
    document.removeEventListener("contextmenu", openFromPointer);
    document.removeEventListener("keydown", openFromKeys);
});
</script>

<template>
    <Menu ref="menuPanel" external keeps-open-without-items :label="menu?.label ?? 'Actions'" data-context-menu-panel @closed="close">
        <template v-if="asking !== null && asking.confirmation !== undefined">
            <p class="px-2 py-1.5 text-small text-text-2" data-context-question>{{ asking.confirmation.question }}</p>
            <MenuItem @click="asking = null">Cancel</MenuItem>
            <MenuItem @click="choose(asking)">{{ asking.confirmation.confirmLabel }}</MenuItem>
        </template>
        <template v-else-if="status === 'loading'">
            <MenuSkeleton />
        </template>
        <template v-else-if="status !== 'ready' || menu === null || menu.groups.length === 0">
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-unavailable>No actions here</p>
        </template>
        <template v-else>
            <div class="menu-items-arrive flex flex-col">
                <template v-for="(group, index) in menu.groups" :key="group.key">
                    <template v-if="index > 0">
                        <MenuSeparator />
                    </template>
                    <div role="group" class="flex flex-col">
                        <template v-for="item in group.items" :key="item.key">
                            <MenuItem :disabled="item.disabledReason !== undefined" @click="choose(item)">
                                <template v-if="item.icon !== undefined" #leading>
                                    <Icon :name="item.icon" :size="14" />
                                </template>
                                {{ item.label }}
                                <template v-if="item.disabledReason !== undefined">
                                    <MenuItemSub>{{ item.disabledReason }}</MenuItemSub>
                                </template>
                            </MenuItem>
                        </template>
                    </div>
                </template>
            </div>
        </template>
    </Menu>
</template>
