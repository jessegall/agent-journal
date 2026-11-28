import { useAppContext } from "@kit/appContext";
import { useHostProp } from "@kit/hostProp";
import { keyedPost } from "@kit/keyedPost";
import { newRequestId } from "@kit/requestId";
import { startMain } from "@kit/sessionStarts";
import { ref } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { keepNewChatChoice, readNewChatChoice } from "../newChatChoice";
import { useStartDriverChoice } from "./useStartDriverChoice";

export type { StartDriver } from "./useStartDriverChoice";

/**
 * The start picker's choices for an ended chat, from the app context so they show on its first paint: driver, account,
 * model and effort, the chat's last run or the user's last new chat preselected, and Start. A refused start keeps them
 * to send again.
 */
export function useStartChoice(agent: () => AgentOptionData) {
  const { viewer } = useAppContext();
  const viewerId = viewer.value.id ?? "guest";
  const hostProp = useHostProp();
  // An ended chat starts as it ran last: on the driver of its newest conversation.
  const lastRun = () => agent().conversations[0]?.driver;
  const choosing = useStartDriverChoice(() =>
    lastRun() === undefined ? readNewChatChoice(viewerId) : { family: lastRun() },
  );
  const { chosen, accountId, model, effort } = choosing;
  // Only the post itself is this component's: whether a start is out, refused or running comes from the agent's status.
  const isSending = ref(false);
  const refusal = ref<string | null>(null);
  let requestId = newRequestId();

  function chooseDriver(...args: Parameters<typeof choosing.chooseDriver>): void {
    choosing.chooseDriver(...args);
    refusal.value = null;
  }

  // A start the server refused at once keeps every choice; Start again sends a new start.
  function refuse(reason: string): void {
    refusal.value = reason;
    requestId = newRequestId();
  }

  function start(): void {
    const choice = choosing.choice();

    if (choice === null || isSending.value) {
      return;
    }

    const key = requestId;
    isSending.value = true;
    refusal.value = null;
    keyedPost(
      startMain.url(agent().profileKey),
      {
        requestId: key,
        agentId: agent().id,
        driver: choice.family,
        model: choice.model,
        effort: choice.effort,
        accountId: choice.accountId,
        accountRevision: choice.accountRevision,
      },
      key,
      {
        onAccepted: () => keepNewChatChoice(viewerId, choice),
        onRefused: (reason) => refuse(reason ?? "The session could not be started."),
        onUncertain: () => refuse("We could not confirm the session started; the chat shows where it stands."),
        onFinish: () => (isSending.value = false),
      },
      [hostProp],
    );
  }

  return {
    startable: choosing.startable,
    notSignedIn: choosing.notSignedIn,
    chosen,
    accountId,
    model,
    effort,
    isSending,
    refusal,
    isAsLastTime: choosing.isPreferred,
    chooseDriver,
    start,
  };
}

export type StartChoice = ReturnType<typeof useStartChoice>;
