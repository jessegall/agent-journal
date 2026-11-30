import { useHostProp } from "@library/hostProp";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { assignAgentProject, unassignAgentProject } from "@library/sessionStarts";
import { useWindowReload } from "@library/useWindowQuery";
import { ref } from "vue";
import type { AgentOptionData } from "@generated/types/chat";

export function seenAgentProject(agent: AgentOptionData) {
  return {
    id: agent.id,
    name: agent.name,
    hasSession: agent.sessionId !== null,
    workspace: agent.workspace === null ? null : { ...agent.workspace },
    revision: agent.projectRevision,
    changeId: agent.waitingChangeId,
    waitingLine: agent.waitingProjectLine,
  };
}

type SeenAgentProject = ReturnType<typeof seenAgentProject>;
type ProjectChoice =
  | { action: "assign"; place: string; writes: boolean }
  | { action: "withdraw" }
  | { action: "unassign" };

export function useAgentProject() {
  const reload = useWindowReload();
  const hostProp = useHostProp();
  const pending = ref(false);
  const refusal = ref<string | null>(null);
  let outstanding: { intent: string; key: string } | null = null;

  function forget(): void {
    outstanding = null;
  }

  function send(seen: SeenAgentProject, choice: ProjectChoice, accepted: () => void, refused: () => void): void {
    if (pending.value) return;

    const route = choice.action === "unassign" ? unassignAgentProject : assignAgentProject;
    const address = route.url(seen.id);
    const fields = { seenRevision: seen.revision, seenChange: seen.changeId ?? "none" };
    const body: Record<string, string | number> = { ...fields };
    if (choice.action === "assign") {
      body.place = choice.place;
      if (choice.writes) body.allowsDirectWrites = "1";
    }
    if (choice.action === "withdraw") body.withdraw = "1";
    const intent = JSON.stringify([address, body]);

    if (outstanding?.intent !== intent) outstanding = { intent, key: newRequestId() };

    pending.value = true;
    refusal.value = null;
    keyedPost(address, body, outstanding.key, {
      onAccepted: () => {
        forget();
        accepted();
      },
      onRefused: (reason) => {
        forget();
        refusal.value = reason ?? "The project change was refused.";
        refused();
      },
      onUncertain: () => {
        refusal.value = "We could not confirm the change. Try again to recover its answer.";
        reload({});
      },
      onFinish: () => (pending.value = false),
    }, [hostProp]);
  }

  return { pending, refusal, forget, send };
}
