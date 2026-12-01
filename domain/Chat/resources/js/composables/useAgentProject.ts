import { useHostProp } from "@library/hostProp";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { setProjectAccess } from "@library/sessionStarts";
import { reloadChat } from "../chatReload";
import { ref } from "vue";
import type { AgentOptionData } from "@generated/types/chat";

/** The agent's project access as the owner saw it when opening the dialog: each edit is checked against its revision. */
export function seenAgentProject(agent: AgentOptionData) {
    return {
        id: agent.id,
        name: agent.name,
        hasSession: agent.sessionId !== null,
        revision: agent.projectRevision,
        rows: agent.projectAccess.map((row) => ({ ...row })),
    };
}

type SeenAgentProject = ReturnType<typeof seenAgentProject>;
export type AccessChoice =
    | { project: string; access: "off" }
    | { project: string | null; access: "read_only" | "writable"; place: string };

/** Saves one project's access at a time; a lost answer is asked again under the same key. */
export function useAgentProject() {
    const hostProp = useHostProp();
    const pending = ref(false);
    const refusal = ref<string | null>(null);
    let outstanding: { intent: string; key: string } | null = null;

    function forget(): void {
        outstanding = null;
    }

    function send(seen: SeenAgentProject, choice: AccessChoice, accepted: () => void, refused: () => void): void {
        if (pending.value) return;

        const address = setProjectAccess.url(seen.id);
        const body: Record<string, string | number> = { seenRevision: seen.revision, access: choice.access };
        if (choice.project !== null) body.project = choice.project;
        if (choice.access !== "off") {
            body.place = choice.place;
        }
        const intent = JSON.stringify([address, body]);

        if (outstanding?.intent !== intent) outstanding = { intent, key: newRequestId() };

        pending.value = true;
        refusal.value = null;
        keyedPost(
            address,
            body,
            outstanding.key,
            {
                onAccepted: () => {
                    forget();
                    accepted();
                },
                onRefused: (reason) => {
                    forget();
                    refusal.value = reason ?? "The project access change was refused.";
                    refused();
                },
                onUncertain: () => {
                    refusal.value = "We could not confirm the change. Try again to recover its answer.";
                    reloadChat();
                },
                onFinish: () => (pending.value = false),
            },
            [hostProp],
        );
    }

    return { pending, refusal, forget, send };
}
