<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, useTemplateRef, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Menu from "@components/menu/Menu.vue";
import MenuDataGroups from "@components/menu/MenuDataGroups.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { useHostedPageActions } from "@/composables/usePageActions";
import type { MenuItemData, ShellData } from "@/generated/types/core";
import { useShortcuts } from "@shared/shortcuts";
import { focusedTargetOf, pointerTargetOf, useMenuHost } from "@shared/useContextMenu";
import { translate } from "@shared/translate";

/**
 * The shell's one context menu: a right click, Shift+F10 or the Menu key on a marked record opens the menu the server
 * sends for it. It closes when its target goes away, its subject changes or the page changes.
 */

// ----------[ State ]----------

const menuPanel = useTemplateRef<InstanceType<typeof Menu>>("menuPanel");
const anchorWatch = new MutationObserver(closeWhenAnchorChanged);

// ----------[ Composables ]----------

const host = useMenuHost();
const pageActions = useHostedPageActions();
const page = usePage<{ shell?: ShellData }>();

// ----------[ Computed ]----------

const texts = computed(() => page.props.shell?.menu ?? null);
const hasItems = computed(() => host.menu.value?.groups.some((group) => group.items.length > 0) ?? false);

const shownCase = computed(() => {
    if (host.status.value === "ready") return hasItems.value ? "menu" : "empty";

    return host.status.value;
});

const statusText = computed(() => {
    if (shownCase.value === "loading") return texts.value?.loading;
    if (shownCase.value === "unavailable") return texts.value?.unavailable;

    return texts.value?.empty;
});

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

onBeforeUnmount(() => {
    document.removeEventListener("contextmenu", openFromPointer);
    document.removeEventListener("keydown", openFromKeys);
    anchorWatch.disconnect();
});

// ----------[ Methods ]----------

function showOpened(opened: typeof host.opened.value): void {
    if (opened === null) return menuPanel.value?.close();

    menuPanel.value?.openAtPoint(opened.point.left, opened.point.top, opened.target.opener);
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
        external
        keeps-open-without-items
        :label="texts?.label ?? ''"
        data-context-menu-panel
        @closed="host.close"
    >
        <SwitchCase :value="shownCase">
            <template #menu>
                <MenuDataGroups :menu="host.menu.value!" @choose="choose" />
            </template>
            <template #failed>
                <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-failed>{{ texts?.failed }}</p>
            </template>
            <template #default>
                <p class="px-2 py-1.5 text-small text-text-3" role="status" data-context-status>{{ statusText }}</p>
            </template>
        </SwitchCase>
        <template v-if="shownCase === 'failed'" #footer>
            <div class="flex justify-end px-1.5 pb-1.5">
                <GhostButton data-context-retry @click="host.read">{{ page.props.shell?.retry }}</GhostButton>
            </div>
        </template>
    </Menu>
</template>
