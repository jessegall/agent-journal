import { router, useForm } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, type ComputedRef } from "vue";
import { opensPage } from "@shared/childPage";
import { pathOf } from "@shared/pathOf";
import { useTabChanges } from "./useTabChanges";
import type { ChatLayoutData, ChatTabData } from "@generated/types/chat";

/** The chats you have open as they show now, and what closes and moves them. */
export type ChatTabsState = {
    shownLayout: ComputedRef<ChatLayoutData>;
    isOpening: ComputedRef<boolean>;
    close: (key: string) => void;
    move: (key: string, before: string | null) => void;
};

/**
 * Closes, moves and opens the tabs of chats the moment the viewer asks for it, before the server answers. What the
 * server refuses goes back to how it was.
 */
export function useChatTabs(layout: () => ChatLayoutData): ChatTabsState {
    const closedKeys = ref<string[]>([]);
    const movedOrder = ref<string[] | null>(null);
    const opening = ref<{ id: string; key: string } | null>(null);
    const currentTabs = useTabChanges(layout);

    const shownTabs = computed(() => inOrder(currentTabs.value, movedOrder.value).filter(({ key }) => !isClosed(key)));

    const shownLayout = computed(() => ({
        ...layout(),
        tabs: shownTabs.value,
        currentKey: opening.value?.key ?? layout().currentKey,
    }));

    const stops = [
        router.on("before", (event) => {
            const { visit } = event.detail;
            const isToPage = opensPage(visit) && !visit.prefetch && !visit.async;
            const tab = isToPage ? layout().tabs.find(({ href }) => pathOf(href) === visit.url.pathname) : undefined;

            // Another listener may still stop the visit, such as a question about unsaved work.
            queueMicrotask(() => {
                if (tab && !event.defaultPrevented) opening.value = { id: visit.id, key: tab.key };
            });
        }),
        router.on("navigate", () => {
            // The answer to closing the open chat stands at its own address; the next one is still to come.
            if (opening.value?.id !== "") forgetOpening();
        }),
        router.on("finish", ({ detail }) => {
            if (detail.visit.id === opening.value?.id) forgetOpening();
        }),
    ];

    onUnmounted(() => stops.forEach((stop) => stop()));

    function isClosed(key: string): boolean {
        return closedKeys.value.includes(key);
    }

    function forgetOpening(): void {
        opening.value = null;
    }

    function close(key: string): void {
        const { tabs, currentKey } = shownLayout.value;
        const index = tabs.findIndex((tab) => tab.key === key);

        if (index === -1) return;

        const { closeUrl } = tabs[index];
        const isOpen = key === currentKey;
        const next = tabs[index - 1] ?? tabs[index + 1];

        const openNext = (): void => {
            if (isOpen) router.visit(next?.href ?? layout().listHref);
        };

        closedKeys.value = [...closedKeys.value, key];

        if (!closeUrl) return openNext();

        // The tab beside it is chosen at once; its chat comes when the closed one is really closed.
        if (isOpen && next) opening.value = { id: "", key: next.key };

        let isTaken = false;

        useForm({}).post(closeUrl, {
            preserveScroll: true,
            preserveState: true,
            only: ["layout"],
            onSuccess: () => {
                isTaken = true;
            },
            // A visit started before this one is finished would cancel it, and so bring the tab back.
            onFinish: () => {
                if (isTaken) openNext();
            },
            onError: () => reopen(key),
            onCancel: () => reopen(key),
            onNetworkError: () => reopen(key),
            onHttpException: () => reopen(key),
        });
    }

    function reopen(key: string): void {
        closedKeys.value = closedKeys.value.filter((closed) => closed !== key);
        forgetOpening();
    }

    function move(key: string, before: string | null): void {
        const tabs = shownTabs.value;
        const tab = tabs.find((candidate) => candidate.key === key);

        if (!tab?.moveUrl) return;

        const others = tabs.filter((candidate) => candidate.key !== key && candidate.moveUrl);
        // A tab moves within its own row, the pinned ones or the others, as each keeps an order of its own.
        const row = others.filter((candidate) => candidate.isPinned === tab.isPinned);
        const found = row.findIndex((candidate) => candidate.key === before);
        const index = found === -1 ? row.length : found;
        const placed = row.toSpliced(index, 0, tab);
        const pinned = tab.isPinned ? placed : others.filter((candidate) => candidate.isPinned);
        const unpinned = tab.isPinned ? others.filter((candidate) => !candidate.isPinned) : placed;
        const fixed = tabs.filter((candidate) => !candidate.moveUrl);

        movedOrder.value = [...pinned, ...unpinned, ...fixed].map((moved) => moved.key);

        useForm({ after: row[index - 1]?.key ?? null, before: row[index]?.key ?? null }).post(tab.moveUrl, {
            preserveScroll: true,
            preserveState: true,
            only: ["layout"],
            onFinish: () => (movedOrder.value = null),
        });
    }

    return { shownLayout, isOpening: computed(() => opening.value !== null), close, move };
}

function inOrder(tabs: ChatTabData[], order: string[] | null): ChatTabData[] {
    if (order === null) return tabs;

    return tabs.toSorted((one, other) => order.indexOf(one.key) - order.indexOf(other.key));
}
