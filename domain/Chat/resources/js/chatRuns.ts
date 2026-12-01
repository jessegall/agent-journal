import type { AgentLogLineData } from "@generated/types/chat";
import type { SessionActivityStatus } from "@library/CoreTypes";

const labels = {
    start: { active: "Starting the agent", done: "Started the agent", failed: "The agent did not start" },
    turn: { active: "Opening a turn", done: "Opened a turn", failed: "The turn did not open" },
    end: { active: "Ending the session", done: "Ended the session", failed: "The session did not end" },
    interrupt: { active: "Stopping the turn", done: "Stopped the turn", failed: "The turn did not stop" },
};

type RunType = keyof typeof labels;
type RunState = keyof (typeof labels)[RunType];

export type ChatRun = {
    id: string;
    at: string;
    type: RunType;
    label: string;
    state: RunState;
    lines: AgentLogLineData[];
};

function typeOf(line: AgentLogLineData, previous: RunType): RunType {
    if (line.type === "start-ended") {
        return "end";
    }

    if (line.type === "turn-interrupted") {
        return "interrupt";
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

    // A requested turn runs only while the session works; once the session is idle again the request was answered.
    const isTurnRunning = type === "turn" && line.type === "turn-requested" && session === "working";

    if (line.retryAt !== null || isTurnRunning) {
        return "active";
    }

    if (type === "start" && (session === "failed" || session === "refused")) {
        return "failed";
    }

    return line.isFailure && (type !== "start" || line.type === "abandoned") ? "failed" : "done";
}

export function isSessionMark(run: ChatRun): boolean {
    return run.type === "end" || run.type === "interrupt";
}

export function chatRuns(lines: AgentLogLineData[], session: SessionActivityStatus): ChatRun[] {
    const groups: { type: RunType; lines: AgentLogLineData[] }[] = [];

    for (const line of lines) {
        const previous = groups.at(-1);
        const type = typeOf(line, previous?.type ?? "start");
        const opensTurn = line.type === "turn-requested" && previous?.lines.at(-1)?.type === "turn-opened";

        if (previous?.type === type && !opensTurn && type !== "interrupt") {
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

        return [{ id: first.id, at: first.at, type, state, label: labels[type][state], lines }];
    });
}

/**
 * The one log of a turn: every run of the turn as one, named for the step that runs while it runs, and once the
 * agent's reply has arrived for what it did with its count of steps ("Worked on your message · 3 steps").
 */
export function turnLog(runs: ChatRun[], hasReplied: boolean): ChatRun {
    const first = runs[0];
    const last = runs[runs.length - 1];
    const lines = runs.flatMap((run) => run.lines);
    const failed = runs.find((run) => run.state === "failed");
    const steps = `${lines.length} ${lines.length === 1 ? "step" : "steps"}`;

    if (!hasReplied && last.state === "active") {
        return { ...last, id: first.id, at: first.at, lines };
    }

    if (failed !== undefined) {
        return { ...failed, id: first.id, at: first.at, lines };
    }

    const label = runs.every((run) => run.type === "start")
        ? `Started the agent · ${steps}`
        : `Worked on your message · ${steps}`;

    return { id: first.id, at: first.at, type: last.type, state: "done", label, lines };
}
