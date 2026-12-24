import { router } from "@inertiajs/vue3";
import { onScopeDispose, reactive } from "vue";
import type { TerminalOutputData } from "@generated/types/chat";

/**
 * What the lines of a terminal printed, read from the server once a line wants it. Lines that come in sight together, as
 * when all are open, are read together: the browser reports each in a turn of its own, so a read waits for the last.
 */
export function useTerminalOutputs() {
    const outputs = reactive(new Map<string, string | null>());
    const failedKeys = reactive(new Set<string>());
    const requestedKeys = new Set<string>();

    let waitingKeys: string[] = [];
    let readTimer: number | undefined;

    function readOutput(key: string): void {
        if (outputs.has(key) || requestedKeys.has(key)) return;

        if (waitingKeys.length === 0) readTimer = window.setTimeout(readWaiting);

        requestedKeys.add(key);
        failedKeys.delete(key);
        waitingKeys.push(key);
    }

    function readWaiting(): void {
        const keys = waitingKeys;

        waitingKeys = [];

        router.reload({
            only: ["terminalOutputs"],
            data: { outputs: keys.join(",") },
            preserveErrors: true,
            preserveUrl: true,
            onSuccess: ({ props }) => {
                const read = (props.terminalOutputs as TerminalOutputData[] | undefined) ?? [];

                for (const { key, output } of read) outputs.set(key, output);
            },
            onFinish: () => {
                for (const key of keys) {
                    requestedKeys.delete(key);

                    if (!outputs.has(key)) failedKeys.add(key);
                }
            },
        });
    }

    onScopeDispose(() => window.clearTimeout(readTimer));

    return { outputs, failedKeys, readOutput };
}
