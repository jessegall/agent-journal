import type { AgentLogLineData } from "@generated/types/chat";
import type { SessionActivityStatus } from "@library/CoreTypes";

const labels = {
  start: { active: "Starting the agent", done: "Started the agent", failed: "The agent did not start" },
  turn: { active: "Opening a turn", done: "Opened a turn", failed: "The turn did not open" },
  end: { active: "Ending the session", done: "Ended the session", failed: "The session did not end" },
};

type RunType = keyof typeof labels;
type RunState = keyof (typeof labels)[RunType];

export type ChatRun = {
  id: string;
  at: string;
  label: string;
  state: RunState;
  lines: AgentLogLineData[];
};

function typeOf(line: AgentLogLineData, previous: RunType): RunType {
  if (line.type === "start-ended") {
    return "end";
  }

  if (line.type.startsWith("turn-")) {
    return "turn";
  }

  if (line.type === "retrying" || line.type === "abandoned") {
    return previous;
  }

  return "start";
}

function stateOf(type: RunType, line: AgentLogLineData, session: SessionActivityStatus): RunState {
  if (type === "start" && (session === "starting" || session === "verifying")) {
    return "active";
  }

  if (line.retryAt !== null || (type === "turn" && line.type === "turn-requested")) {
    return "active";
  }

  if (type === "start" && (session === "failed" || session === "refused")) {
    return "failed";
  }

  return line.isFailure && (type !== "start" || line.type === "abandoned") ? "failed" : "done";
}

export function chatRuns(lines: AgentLogLineData[], session: SessionActivityStatus): ChatRun[] {
  const groups: { type: RunType; lines: AgentLogLineData[] }[] = [];

  for (const line of lines) {
    const previous = groups.at(-1);
    const type = typeOf(line, previous?.type ?? "start");
    const opensTurn = line.type === "turn-requested" && previous?.lines.at(-1)?.type === "turn-opened";

    if (previous?.type === type && !opensTurn) {
      previous.lines.push(line);
    } else {
      groups.push({ type, lines: [line] });
    }
  }

  return groups.flatMap(({ type, lines }, index) => {
    const first = lines[0];
    const last = lines.at(-1);

    if (last === undefined) {
      return [];
    }

    const state = stateOf(type, last, index === groups.length - 1 ? session : "idle");

    return [{ id: first.id, at: first.at, state, label: labels[type][state], lines }];
  });
}
