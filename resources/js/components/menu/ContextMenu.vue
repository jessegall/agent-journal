<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import Menu from "@components/menu/Menu.vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import { useShortcuts } from "@shared/shortcuts";
import { keepsBrowserMenu, surfaceOf, useContextMenu, type ContextSurface } from "@shared/useContextMenu";
import { translate } from "@shared/translate";
import { provideActionScope } from "@/composables/usePageActions";

/**
 * The context menu of a list page: a right click, Shift+F10 or the menu key on an item whose record offers actions
 * opens them, read from the server.
 */

// ----------[ State ]----------

const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");

// ----------[ Composables ]----------

const { status, menu, read, close } = useContextMenu();

// ----------[ Computed ]----------

const hasItems = computed(() => menu.value?.groups.some((group) => group.items.length > 0) ?? false);

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => menu.value?.forms ?? [] });

useShortcuts(translate("core.frontend.menu.context.menus_and_lists"), [
    { keys: ["Menu"], does: translate("core.frontend.menu.context.open_the_context_menu") },
    { keys: ["Shift", "F10"], does: translate("core.frontend.menu.context.open_the_context_menu") },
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
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-loading>
                {{ translate("core.frontend.menu.context.reading_the_actions") }}
            </p>
        </template>
        <template v-else-if="!hasItems || !menu">
            <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-empty>
                {{ translate("core.frontend.menu.context.no_actions_here") }}
            </p>
        </template>
        <template v-else>
            <MenuDataGroups :menu="menu" />
        </template>
    </Menu>
</template>
