import { ref, watch, type Ref } from "vue";
import { liveReloads } from "@shared/liveReloadQueue";
import { useViewerEvent } from "@shared/useViewerEvent";
import { useConversationHost } from "../conversationHost";
import type { ChatAgentActivityData, ChatShowPage } from "@generated/types/chat";

const ACTIVITY_SHOWN = ".ChatAgentActivityShown";

type ActivityShown = { inboxId: string; activity?: ChatAgentActivityData; isFirst?: boolean };

// As many as the server keeps of a run.
const RECENT_LIMIT = 20;

/**
 * The latest commands of the chat's agent: each broadcast brings the one that was added, so nothing is asked for; one too
 * big to send brings none, and the page reads them again.
 */
export function useAgentActivity(
    props: Pick<ChatShowPage, "conversation" | "agentActivity">,
): Ref<ChatAgentActivityData[]> {
    const { nameOf } = useConversationHost();
    const shown = ref<ChatAgentActivityData[]>(props.agentActivity);

    watch(
        () => props.agentActivity,
        (read) => (shown.value = read),
    );

    useViewerEvent<ActivityShown>(ACTIVITY_SHOWN, ({ inboxId, activity, isFirst }) => {
        if (inboxId !== props.conversation.key) return;

        if (activity) {
            const before = isFirst ? [] : shown.value.filter(({ key }) => key !== activity.key);

            shown.value = [...before, activity].slice(-RECENT_LIMIT);

            return;
        }

        liveReloads.gather([nameOf("agentActivity")]);
    });

    return shown;
}
