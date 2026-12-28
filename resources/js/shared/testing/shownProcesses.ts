import type { ShownProcessData } from "@/generated/types/core";

type Listener = (sent: { process: ShownProcessData }) => void;

const listeners = new Set<Listener>();

/**
 * Stands in for @shared/echo: what a test sends with sendProcess reaches every place that follows a process.
 */
export const echoOfProcesses = {
    journalEcho: () => ({ private: () => ({ listen: (_event: string, listener: Listener) => listeners.add(listener) }) }),
};

/**
 * Has the server say what a running process did.
 */
export function sendProcess(processId: string, given: Partial<ShownProcessData>): void {
    const process = { processId, isOver: false, progress: null, memory: null, addition: null, ...given };

    listeners.forEach((listener) => listener({ process }));
}
