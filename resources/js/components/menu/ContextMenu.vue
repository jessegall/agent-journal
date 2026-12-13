<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import { useShortcuts } from "@shared/shortcuts";
import { keepsBrowserMenu, surfaceOf, useContextMenu, type ContextSurface } from "@shared/useContextMenu";

/**
 * The context menu of a list page: a right click, Shift+F10 or the menu key on an item whose record offers actions
 * opens them, read from the server.
 */

// ----------[ State ]----------

const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");

// ----------[ Composables ]----------

const { status, actions, read, close } = useContextMenu();

// ----------[ Lifecycle ]----------

useShortcuts("Menus and lists", [
    { keys: ["Menu"], does: "Open the context menu of the focused item" },
    { keys: ["Shift", "F10"], does: "Open the context menu of the focused item" },
]);

onMounted(() => {
    document.addEventListener("contextmenu", openFromPointer);
    document.addEventListener("keydown", openFromKeys);
});

onBeforeUnmount(() => {
    document.removeEventListener("contextmenu", openFromPointer);
    document.removeEventListener("keydown", openFromKeys);
});

// ----------[ Methods ]----------

function openOn(opened: ContextSurface, left: number, top: number): void {
    read(opened);
    void menuPanel.value?.openAtPoint(left, top, opened.element);
}

function openFromPointer(event: MouseEvent): void {
    const opened = keepsBrowserMenu(event) ? null : surfaceOf(event);

    if (opened === null) return;

    event.preventDefault();
    openOn(opened, event.clientX, event.clientY);
}

function openFromKeys(event: KeyboardEvent): void {
    const isMenuKey = event.key === "ContextMenu" || (event.key === "F10" && event.shiftKey);
    const opened = isMenuKey ? surfaceOf(event) : null;

    if (opened === null) return;

    event.preventDefault();
    const box = opened.element.getBoundingClientRect();
    openOn(opened, box.left, box.bottom);
}
</script>

<template>
    <Menu ref="menuPanel" external keeps-open-without-items :label="'Actions'" data-context-menu-panel @closed="close">
        <template v-if="status === 'loading'">
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-loading>Reading the actions…</p>
        </template>
        <template v-else-if="actions.length === 0">
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-empty>No actions here</p>
        </template>
        <template v-else>
            <template v-for="action in actions" :key="action.label">
                <PageActionMenuItem :action="action" />
            </template>
        </template>
    </Menu>
</template>
