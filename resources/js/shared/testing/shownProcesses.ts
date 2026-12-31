import type { ShownProcessData } from "@/generated/types/core";

type Listener = (sent: { process: ShownProcessData }) => void;

const listeners = new Set<Listener>();

/** The server sends it under this name, which App\\Http\\Live\\ProcessShown gives; listening for another is refused. */
const SENT_AS = ".ProcessShown";

class EventNeverSent extends Error {
    constructor(event: string) {
        super(`The server sends no event named ${event}; it sends ${SENT_AS}.`);
    }
}

function listen(event: string, listener: Listener): void {
    if (event !== SENT_AS) throw new EventNeverSent(event);

    listeners.add(listener);
}

/**
 * Stands in for @shared/echo: what a test sends with sendProcess reaches every place that follows a process.
 */
export const echoOfProcesses = {
    journalEcho: () => ({ private: () => ({ listen }) }),
};

/**
 * Has the server say what a running process did.
 */
export function sendProcess(processId: string, given: Partial<ShownProcessData>): void {
    const process = { processId, isOver: false, progress: null, memory: null, addition: null, ...given };

    listeners.forEach((listener) => listener({ process }));
}
