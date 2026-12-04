import { reactive, ref } from "vue";
import type { Ref } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";

/**
 * The chats one user keeps open: the tabs in their order, and the same chats the most recently used first.
 */
export type OpenChats = { agentIds: string[]; recent: string[]; foldedAgentIds: string[] };

/**
 * The tab closed last, with the place it had, until it is brought back or its notice is dismissed.
 */
export type ClosedTab = { agentId: string; name: string; place: number };

const stores = new Map<string, OpenChats>();

// The closed tab outlives the page that closed it: closing the chat on screen moves to the next chat's page.
const closedTabs = new Map<string, Ref<ClosedTab | null>>();

function readKept(key: string): OpenChats {
    return (
        readStoredJson<OpenChats>("local", key, (decoded) => {
            const read = decoded as Partial<OpenChats> | null;

            if (!Array.isArray(read?.agentIds)) {
                return null;
            }

            const agentIds = read.agentIds.filter((id) => typeof id === "string");
            const recent = (Array.isArray(read.recent) ? read.recent : []).filter((id) => agentIds.includes(id));
            const folded = Array.isArray(read.foldedAgentIds) ? read.foldedAgentIds : [];
            const foldedAgentIds = [...new Set(folded.filter((id) => typeof id === "string" && !agentIds.includes(id)))];

            return { agentIds, recent: [...recent, ...agentIds.filter((id) => !recent.includes(id))], foldedAgentIds };
        }) ?? { agentIds: [], recent: [], foldedAgentIds: [] }
    );
}

/**
 * The open chats of one user, their tabs kept in this browser across reloads: open one (a new tab goes last, and it
 * becomes the most recently used), close one, and bring a closed one back. Every part that reads them shares the store.
 */
export function useOpenChats(viewerId: string) {
    const key = `journal.open-chats.${viewerId}`;
    const known = stores.get(key);
    const closed = closedTabs.get(key) ?? ref<ClosedTab | null>(null);
    closedTabs.set(key, closed);
    const chats = known ?? reactive(readKept(key));

    if (known === undefined) {
        stores.set(key, chats);
    }

    function keep(): void {
        keepStoredJson("local", key, chats);
    }

    function open(agentId: string): void {
        chats.foldedAgentIds = chats.foldedAgentIds.filter((id) => id !== agentId);

        if (!chats.agentIds.includes(agentId)) {
            chats.agentIds = [...chats.agentIds, agentId];
        }

        chats.recent = [agentId, ...chats.recent.filter((id) => id !== agentId)];

        if (closed.value?.agentId === agentId) {
            forgetClosed();
        }

        keep();
    }

    function close(agentId: string, name: string): void {
        closed.value = { agentId, name, place: chats.agentIds.indexOf(agentId) };
        chats.foldedAgentIds = [agentId, ...chats.foldedAgentIds.filter((id) => id !== agentId)];
        chats.agentIds = chats.agentIds.filter((id) => id !== agentId);
        chats.recent = chats.recent.filter((id) => id !== agentId);
        keep();
    }

    // The tab closed last comes back at the place it had, as the least recently used.
    function restore(): void {
        const tab = closed.value;

        if (tab === null) {
            return;
        }

        const others = chats.agentIds.filter((id) => id !== tab.agentId);
        chats.agentIds = [...others.slice(0, tab.place), tab.agentId, ...others.slice(tab.place)];
        chats.recent = [...chats.recent.filter((id) => id !== tab.agentId), tab.agentId];
        chats.foldedAgentIds = chats.foldedAgentIds.filter((id) => id !== tab.agentId);
        closed.value = null;
        keep();
    }

    function discard(agentIds: string[]): void {
        chats.agentIds = chats.agentIds.filter((id) => !agentIds.includes(id));
        chats.recent = chats.recent.filter((id) => !agentIds.includes(id));
        chats.foldedAgentIds = chats.foldedAgentIds.filter((id) => !agentIds.includes(id));

        if (closed.value && agentIds.includes(closed.value.agentId)) {
            forgetClosed();
        }

        keep();
    }

    function forgetClosed(): void {
        closed.value = null;
    }

    return { chats, closed, open, close, restore, forgetClosed, discard };
}
