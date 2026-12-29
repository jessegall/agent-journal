import { router, usePage } from "@inertiajs/vue3";
import { onScopeDispose, ref, shallowRef, useId } from "vue";
import { followAnswer } from "@shared/liveListening";
import type { MenuData, MenuReplyData } from "@/generated/types/core";

/**
 * The menu of a mark, which its place reads when it shows it, such as a submenu. A reply to another opening is never taken.
 */
export function useFetchedMenu(mark: () => string) {
    const page = usePage<{ menuReply?: MenuReplyData }>();
    const menu = shallowRef<MenuData | null>(null);
    const id = useId();
    const status = ref<"loading" | "ready" | "failed">("loading");
    let openings = 0;
    let stopFollowing: (() => void) | null = null;
    let hasAskedListening = false;

    function read(): void {
        const opening = `fetched-${id}-${++openings}`;

        status.value = "loading";
        stopFollowing?.();

        router.reload({
            only: ["menuReply"],
            data: { menuTarget: mark(), menuOpening: opening },
            preserveUrl: true,
            preserveErrors: true,
            onFinish: () => take(opening),
        });
    }

    function take(opening: string): void {
        if (opening !== `fetched-${id}-${openings}`) return;

        const reply = page.props.menuReply;

        menu.value = reply?.opening === opening ? reply.menu : null;
        status.value = menu.value ? "ready" : "failed";
        // The server names these: MenuData::$readAgainOn.
        follow(menu.value?.readAgainOn ?? []);
    }

    /** Reads the menu again once a part still read arrives, also one that arrived before the tab listened. */
    function follow(events: string[]): void {
        if (events.length === 0) {
            hasAskedListening = false;

            return;
        }

        const isAskedNow = !hasAskedListening;

        hasAskedListening = true;
        stopFollowing = followAnswer(events, isAskedNow, read);
    }

    onScopeDispose(() => stopFollowing?.());

    return { menu, status, read };
}
