import { reactive, watch } from "vue";
import { keepStoredJson, readStoredJson } from "@library/browserStorage";

/**
 * The chats one user keeps open: the tabs in their order, and the same chats the most recently used first.
 */
export type OpenChats = { agentIds: string[]; recent: string[] };

const stores = new Map<string, OpenChats>();

function readKept(key: string): OpenChats {
    return (
        readStoredJson<OpenChats>("local", key, (decoded) => {
            const read = decoded as Partial<OpenChats> | null;

            if (!Array.isArray(read?.agentIds)) {
                return null;
            }

            const agentIds = read.agentIds.filter((id) => typeof id === "string");
            const recent = (Array.isArray(read.recent) ? read.recent : []).filter((id) => agentIds.includes(id));

            return { agentIds, recent: [...recent, ...agentIds.filter((id) => !recent.includes(id))] };
        }) ?? { agentIds: [], recent: [] }
    );
}

/**
 * The open chats of one user, their tabs kept in this browser across reloads: open one (a new tab goes last, and it
 * becomes the most recently used), close one, and bring a closed one back. Every part that reads them shares the store.
 */
export function useOpenChats(viewerId: string) {
    const key = `journal.open-chats.${viewerId}`;
    const known = stores.get(key);
    const chats = known ?? reactive(readKept(key));

    if (known === undefined) {
        stores.set(key, chats);
        watch(
            () => ({ agentIds: chats.agentIds, recent: chats.recent }),
            (tabs) => keepStoredJson("local", key, tabs),
            { deep: true },
        );
    }

    function open(agentId: string): void {
        if (!chats.agentIds.includes(agentId)) {
            chats.agentIds = [...chats.agentIds, agentId];
        }

        chats.recent = [agentId, ...chats.recent.filter((id) => id !== agentId)];
    }

    function close(agentId: string): void {
        chats.agentIds = chats.agentIds.filter((id) => id !== agentId);
        chats.recent = chats.recent.filter((id) => id !== agentId);
    }

    // A closed tab comes back at the place it had, as the least recently used.
    function restore(agentId: string, place: number): void {
        const others = chats.agentIds.filter((id) => id !== agentId);
        chats.agentIds = [...others.slice(0, place), agentId, ...others.slice(place)];
        chats.recent = [...chats.recent.filter((id) => id !== agentId), agentId];
    }

    return { chats, open, close, restore };
}
