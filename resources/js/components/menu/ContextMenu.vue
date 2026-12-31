<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import Sheet from "@components/dialog/Sheet.vue";
import ContextMenuContent from "@components/menu/ContextMenuContent.vue";
import Menu from "@components/menu/Menu.vue";
import { useRouterMiddleware } from "@/framework/routerMiddleware";
import { useHostedPageActions } from "@shared/usePageActions";
import type { MenuItemData } from "@/generated/types/core";
import { listenForLongPress, type LongPress } from "@shared/longPress";
import { useShortcuts } from "@shared/shortcuts";
import { focusedTargetOf, isTargetGone, menuTargetOf, pointerTargetOf } from "@shared/menuTarget";
import { useMenuHost } from "@shared/useContextMenu";
import { translate } from "@shared/translate";
import { PHONE_WIDTH } from "@shared/useMediaMatch";

/**
 * The shell's one context menu: a right click, a long press, Shift+F10 or the Menu key anywhere opens the menu the
 * server sends, in place of the browser's (a tab that can be dragged asks for it itself): a field's or a selection's text menu, a marked record's menu with the page's
 * below it, or the page's menu. On a phone it is a sheet with the name of its record, and it closes when its target goes away or the page changes.
 */

// ----------[ State ]----------

const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");
const anchorWatch = new MutationObserver(closeWhenAnchorChanged);
const isSheet = ref(false);
const isRaised = ref(false);

// ----------[ Composables ]----------

const host = useMenuHost();
const pageActions = useHostedPageActions();
const page = usePage();

// ----------[ Computed ]----------

const label = computed(() => page.props.shell.menu.label);
const isSheetOpen = computed(() => isSheet.value && host.opened.value !== null);
const title = computed(() => host.opened.value?.target.title);

// ----------[ Watchers ]----------

watch(host.opened, showOpened);

// ----------[ Lifecycle ]----------

useShortcuts(translate("core.frontend.menu.context.menus_and_lists"), [
    { keys: ["Menu"], does: translate("core.frontend.menu.context.open") },
    { keys: ["Shift", "F10"], does: translate("core.frontend.menu.context.open") },
]);

onMounted(() => {
    document.addEventListener("contextmenu", openFromPointer);
    document.addEventListener("keydown", openFromKeys);
    anchorWatch.observe(document.body, { subtree: true, childList: true, attributeFilter: ["data-context-menu"] });
});

onBeforeUnmount(useRouterMiddleware([{ handlers: () => ({ navigate: () => host.close() }) }]));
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
    isRaised.value = opened.target.opener.closest('[role="dialog"]') !== null;

    if (!isSheet.value) menuPanel.value?.openAtPoint(opened.point.left, opened.point.top, opened.target.opener);
}

function openFromPointer(event: MouseEvent): void {
    event.preventDefault();
    host.openWithPage(pointerTargetOf(event), { left: event.clientX, top: event.clientY });
}

function openFromKeys(event: KeyboardEvent): void {
    const isMenuKey = event.key === "ContextMenu" || (event.key === "F10" && event.shiftKey);

    if (!isMenuKey) return;

    event.preventDefault();

    const target = focusedTargetOf(document.activeElement);
    const box = target.opener.getBoundingClientRect();

    host.openWithPage(target, { left: box.left, top: box.bottom });
}

function allowsLongPress(element: Element): boolean {
    return element.closest("[data-tab-draggable]") === null;
}

function openFromLongPress(press: LongPress): void {
    host.openWithPage(menuTargetOf(press.element), { left: press.left, top: press.top });
}

function closeWhenAnchorChanged(): void {
    const target = host.opened.value?.target;

    if (target !== undefined && isTargetGone(target)) host.close();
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
    <Sheet :is-open="isSheetOpen" :label="label" :raised="isRaised" @close="host.close">
        <template v-if="isSheetOpen">
            <template v-if="title">
                <header class="sticky top-0 z-1 flex h-13 flex-none bg-raised items-center border-b border-line px-1.5">
                    <CloseButton :label="translate('core.frontend.words.close')" class="size-11!" @click="host.close" />
                    <b class="min-w-0 truncate pl-1 text-[15px] font-semibold">{{ title }}</b>
                </header>
            </template>
            <div class="flex flex-col p-1.5"><ContextMenuContent in-sheet @choose="choose" /></div>
        </template>
    </Sheet>
</template>
