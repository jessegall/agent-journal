import { router, usePage } from "@inertiajs/vue3";
import { onMounted, ref, shallowRef, useId } from "vue";
import type { MenuData, MenuReplyData } from "@/generated/types/core";

/**
 * The menu of a mark, read when its place shows it, such as a submenu. A reply to another opening is never taken.
 */
export function useFetchedMenu(mark: () => string) {
    const page = usePage<{ menuReply?: MenuReplyData }>();
    const menu = shallowRef<MenuData | null>(null);
    const id = useId();
    const status = ref<"loading" | "ready" | "failed">("loading");
    let openings = 0;

    onMounted(read);

    function read(): void {
        const opening = `fetched-${id}-${++openings}`;

        status.value = "loading";

        router.reload({
            only: ["menuReply"],
            data: { menuTarget: mark(), menuOpening: opening },
            preserveUrl: true,
            preserveErrors: true,
            onFinish: () => take(opening),
        });
    }

    function take(opening: string): void {
        const reply = page.props.menuReply;

        menu.value = reply?.opening === opening ? reply.menu : null;
        status.value = menu.value ? "ready" : "failed";
    }

    return { menu, status, read };
}
