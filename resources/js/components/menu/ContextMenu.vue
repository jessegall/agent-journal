<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { PageActionData } from "@/generated/types/core";
import { keepsBrowserMenu, surfaceOf, useContextMenu, type ContextSurface } from "@shared/useContextMenu";

/**
 * The context menu of a list page: a right click, Shift+F10 or the menu key on an item whose record offers actions
 * opens them, read from the server; an action with a question asks it first, then visits its address.
 */
const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");
const { status, actions, read, close } = useContextMenu();
const asking = ref<PageActionData | null>(null);

function openOn(opened: ContextSurface, left: number, top: number): void {
    asking.value = null;
    read(opened);
    void menuPanel.value?.openAtPoint(left, top, opened.element);
}

/** A right click on an item opens its record's menu; the browser's own menu shows only in text being edited. */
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

function choose(action: PageActionData): void {
    if (action.confirm !== null && asking.value === null) {
        asking.value = action;

        return;
    }

    asking.value = null;
    menuPanel.value?.close();

    if (action.href !== null) {
        router.visit(action.href, { method: action.method });
    }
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
    <Menu ref="menuPanel" external keeps-open-without-items :label="'Actions'" data-context-menu-panel @closed="close">
        <template v-if="asking !== null">
            <p class="px-2 py-1.5 text-small text-text-2" data-context-question>{{ asking.confirm }}</p>
            <MenuItem @click="asking = null">Cancel</MenuItem>
            <MenuItem @click="choose(asking)">{{ asking.label }}</MenuItem>
        </template>
        <template v-else-if="status === 'loading'">
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-loading>Reading the actions…</p>
        </template>
        <template v-else-if="actions.length === 0">
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-empty>No actions here</p>
        </template>
        <template v-else>
            <template v-for="action in actions" :key="action.label">
                <MenuItem @click="choose(action)">{{ action.label }}</MenuItem>
            </template>
        </template>
    </Menu>
</template>
