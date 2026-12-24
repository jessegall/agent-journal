import { flushPromises } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { TerminalOutputData } from "@generated/types/chat";

interface Reload {
    data: { outputs: string };
    onSuccess: (page: { props: { terminalOutputs: TerminalOutputData[] } }) => void;
    onFinish: () => void;
}

const { reload } = vi.hoisted(() => ({ reload: vi.fn<(options: Reload) => void>() }));

vi.mock("@inertiajs/vue3", () => ({ router: { reload } }));

const { useTerminalOutputs } = await import("./useTerminalOutputs");

function answer(terminalOutputs: TerminalOutputData[]): void {
    const options = reload.mock.lastCall![0];

    options.onSuccess({ props: { terminalOutputs } });
    options.onFinish();
}

beforeEach(() => reload.mockReset());

it("reads what lines want at the same moment together, and each only once", async () => {
    const { outputs, readOutput } = useTerminalOutputs();

    readOutput("a");
    readOutput("b");
    readOutput("a");
    await flushPromises();

    expect(reload).toHaveBeenCalledTimes(1);
    expect(reload.mock.lastCall![0].data).toEqual({ outputs: "a,b" });

    answer([
        { key: "a", output: "A.php" },
        { key: "b", output: null },
    ]);
    readOutput("a");
    readOutput("b");
    await flushPromises();

    expect([...outputs]).toEqual([
        ["a", "A.php"],
        ["b", null],
    ]);
    expect(reload).toHaveBeenCalledTimes(1);
});

it("marks a line whose output did not come, and reads it again when asked", async () => {
    const { outputs, failedKeys, readOutput } = useTerminalOutputs();

    readOutput("a");
    await flushPromises();
    answer([]);
    expect([...failedKeys]).toEqual(["a"]);

    readOutput("a");
    await flushPromises();
    answer([{ key: "a", output: "A.php" }]);

    expect([...failedKeys]).toEqual([]);
    expect(outputs.get("a")).toBe("A.php");
});
