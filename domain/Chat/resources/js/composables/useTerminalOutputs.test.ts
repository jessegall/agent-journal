// @vitest-environment happy-dom
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { effectScope } from "vue";
import type { TerminalOutputData } from "@generated/types/chat";

interface Reload {
    data: { outputs: string };
    onSuccess: (page: { props: { terminalOutputs: TerminalOutputData[] } }) => void;
    onFinish: () => void;
}

const { reload } = vi.hoisted(() => ({ reload: vi.fn<(options: Reload) => void>() }));

vi.mock("@inertiajs/vue3", () => ({ router: { reload } }));

const { useTerminalOutputs } = await import("./useTerminalOutputs");

function terminalOutputs() {
    return effectScope().run(useTerminalOutputs)!;
}

function answer(read: TerminalOutputData[]): void {
    const options = reload.mock.lastCall![0];

    options.onSuccess({ props: { terminalOutputs: read } });
    options.onFinish();
}

beforeEach(() => {
    vi.useFakeTimers();
    reload.mockReset();
});

afterEach(() => vi.useRealTimers());

it("reads what lines want at the same moment together, and each only once", () => {
    const { outputs, readOutput } = terminalOutputs();

    readOutput("a");
    readOutput("b");
    readOutput("a");
    vi.runAllTimers();

    expect(reload).toHaveBeenCalledTimes(1);
    expect(reload.mock.lastCall![0].data).toEqual({ outputs: "a,b" });

    answer([
        { key: "a", output: "A.php" },
        { key: "b", output: null },
    ]);
    readOutput("a");
    readOutput("b");
    vi.runAllTimers();

    expect([...outputs]).toEqual([
        ["a", "A.php"],
        ["b", null],
    ]);
    expect(reload).toHaveBeenCalledTimes(1);
});

it("marks a line whose output did not come, and reads it again when asked", () => {
    const { outputs, failedKeys, readOutput } = terminalOutputs();

    readOutput("a");
    vi.runAllTimers();
    answer([]);
    expect([...failedKeys]).toEqual(["a"]);

    readOutput("a");
    vi.runAllTimers();
    answer([{ key: "a", output: "A.php" }]);

    expect([...failedKeys]).toEqual([]);
    expect(outputs.get("a")).toBe("A.php");
});
