<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import Sheet from "@components/dialog/Sheet.vue";
import ContextMenuContent from "@components/menu/ContextMenuContent.vue";
import Menu from "@components/menu/Menu.vue";
import { useHostedPageActions } from "@/composables/usePageActions";
import { PHONE_WIDTH } from "@/composables/useSidebar";
import type { MenuItemData, ShellData } from "@/generated/types/core";
import { listenForLongPress, type LongPress } from "@shared/longPress";
import { useShortcuts } from "@shared/shortcuts";
import {
    focusedTargetOf,
    keepsBrowserMenu,
    markedElementOf,
    pointerTargetOf,
    useMenuHost,
} from "@shared/useContextMenu";
import { translate } from "@shared/translate";

/**
 * The shell's one context menu: a right click, a long press, Shift+F10 or the Menu key on a marked record opens the
 * menu the server sends for it, in a sheet on a phone. It closes when its target goes away or the page changes.
 */

// ----------[ State ]----------

const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");
const anchorWatch = new MutationObserver(closeWhenAnchorChanged);
const isSheet = ref(false);
const isRaised = ref(false);

// ----------[ Composables ]----------

const host = useMenuHost();
const pageActions = useHostedPageActions();
const page = usePage<{ shell?: ShellData }>();

// ----------[ Computed ]----------

const label = computed(() => page.props.shell?.menu.label ?? "");
const isSheetOpen = computed(() => isSheet.value && host.opened.value !== null);

// ----------[ Watchers ]----------

watch(host.opened, showOpened);

// ----------[ Lifecycle ]----------

useShortcuts(translate("core.frontend.menu.context.menus_and_lists"), [
    { keys: ["Menu"], does: translate("core.frontend.menu.context.open_the_context_menu") },
    { keys: ["Shift", "F10"], does: translate("core.frontend.menu.context.open_the_context_menu") },
]);

onMounted(() => {
    document.addEventListener("contextmenu", openFromPointer);
    document.addEventListener("keydown", openFromKeys);
    anchorWatch.observe(document.body, { subtree: true, childList: true, attributeFilter: ["data-context-menu"] });
});

onBeforeUnmount(router.on("navigate", host.close));
onBeforeUnmount(listenForLongPress(allowsLongPress, openFromLongPress));

onBeforeUnmount(() => {
    document.removeEventListener("contextmenu", openFromPointer);
    document.removeEventListener("keydown", openFromKeys);
    anchorWatch.disconnect();
});

// ----------[ Methods ]----------

function showOpened(opened: typeof host.opened.value): void {
    if (opened === null) return menuPanel.value?.close();

    isSheet.value = window.matchMedia(PHONE_WIDTH).matches;
    isRaised.value = opened.target.element.closest('[role="dialog"]') !== null;

    if (!isSheet.value) menuPanel.value?.openAtPoint(opened.point.left, opened.point.top, opened.target.opener);
}

function openFromPointer(event: MouseEvent): void {
    const target = pointerTargetOf(event);

    if (target === null) return;

    event.preventDefault();
    host.open(target, { left: event.clientX, top: event.clientY });
}

function openFromKeys(event: KeyboardEvent): void {
    const isMenuKey = event.key === "ContextMenu" || (event.key === "F10" && event.shiftKey);
    const target = isMenuKey ? focusedTargetOf(document.activeElement) : null;

    if (target === null) return;

    event.preventDefault();

    const box = target.element.getBoundingClientRect();

    host.open(target, { left: box.left, top: box.bottom });
}

function allowsLongPress(element: Element): boolean {
    return markedElementOf(element) !== null && !keepsBrowserMenu(element);
}

function openFromLongPress(press: LongPress): void {
    const element = markedElementOf(press.element);
    const mark = element?.dataset.contextMenu;

    if (element && mark) host.open({ mark, element, opener: element }, { left: press.left, top: press.top });
}

function closeWhenAnchorChanged(): void {
    const target = host.opened.value?.target;
    const isChanged =
        target !== undefined && (!target.element.isConnected || target.element.dataset.contextMenu !== target.mark);

    if (isChanged) host.close();
}

function choose(item: MenuItemData): void {
    host.choose(item, pageActions);
}
</script>

<template>
    <Menu
        ref="menuPanel"
        :raised="isRaised"
        external
        align="left"
        keeps-open-without-items
        :label="label"
        data-context-menu-panel
        @closed="host.close"
    >
        <template v-if="!isSheet">
            <ContextMenuContent @choose="choose" />
        </template>
    </Menu>
    <Sheet :is-open="isSheetOpen" :title="label" :raised="isRaised" @close="host.close">
        <template v-if="isSheetOpen">
            <div class="flex flex-col p-1.5"><ContextMenuContent in-sheet @choose="choose" /></div>
        </template>
    </Sheet>
</template>
