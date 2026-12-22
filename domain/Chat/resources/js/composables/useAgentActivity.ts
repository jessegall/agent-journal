import { router } from "@inertiajs/vue3";
import { ref, watch, type Ref } from "vue";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { ChatAgentActivityData, ChatShowPage } from "@generated/types/chat";

const ACTIVITY_SHOWN = ".ChatAgentActivityShown";

type ActivityShown = { inboxId: string; activities?: ChatAgentActivityData[] };

/**
 * The latest commands of the chat's agent: each broadcast brings them all, so nothing is asked for; one too big to send
 * brings none, and the page reads them again.
 */
export function useAgentActivity(
    props: Required<Pick<ChatShowPage, "conversation">> & Partial<Pick<ChatShowPage, "agentActivity">>,
): Ref<ChatAgentActivityData[]> {
    const shown = ref<ChatAgentActivityData[]>(props.agentActivity ?? []);

    watch(
        () => props.agentActivity,
        (read) => (shown.value = read ?? []),
    );

    useViewerEvent<ActivityShown>(ACTIVITY_SHOWN, ({ inboxId, activities }) => {
        if (inboxId !== props.conversation.key) return;

        if (activities) {
            shown.value = activities;

            return;
        }

        router.reload({ only: ["agentActivity"], preserveErrors: true });
    });

    return shown;
}
