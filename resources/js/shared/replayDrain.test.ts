import { describe, expect, it, vi } from "vitest";
import { ReplayBatchRefused, drain, endRun, replayRun } from "./replayDrain";
import type { ReplayBatch, ReplayOps } from "./replayDrain";

type Staged = Map<string, number>;

function batch(changes: string[], next: string, more: boolean): ReplayBatch<string> {
    return { reset: false, changes, next, more, upper: "9" };
}

function opsOf(readBatch: ReplayOps<string, Staged, string[]>["readBatch"]) {
    const presented: string[][] = [];
    const ops: ReplayOps<string, Staged, string[]> = {
        readBatch,
        reseed: vi.fn(async () => undefined),
        reduce: (staged, changes) => changes.forEach((change) => staged.set(change, (staged.get(change) ?? 0) + 1)),
        commit: (staged) => {
            const keys = [...staged.keys()];
            staged.clear();

            return keys;
        },
        present: (transitions) => presented.push(transitions),
    };

    return { ops, presented };
}

describe("drain", () => {
    it("reads every batch to the end, commits once and presents after the commit", async () => {
        const readBatch = vi
            .fn()
            .mockResolvedValueOnce(batch(["a"], "c1", true))
            .mockResolvedValueOnce(batch(["b"], "c2", false));
        const { ops, presented } = opsOf(readBatch);
        const run = replayRun<string, Staged>("c0", new Map());

        await drain(run, ops);

        expect(readBatch.mock.calls).toEqual([
            ["c0", undefined],
            ["c1", "9"],
        ]);
        expect(presented).toEqual([["a", "b"]]);
        expect(run.committed).toBe("c2");
        expect(run.staged.size).toBe(0);
    });

    it("keeps the staged batch and its cursor after a transport failure and resumes there", async () => {
        const readBatch = vi
            .fn()
            .mockResolvedValueOnce(batch(["a"], "c1", true))
            .mockRejectedValueOnce(new Error("offline"))
            .mockResolvedValueOnce(batch(["b"], "c2", false));
        const { ops, presented } = opsOf(readBatch);
        const run = replayRun<string, Staged>("c0", new Map());

        await expect(drain(run, ops)).rejects.toThrow("offline");
        expect(run.working).toBe("c1");
        expect(run.committed).toBe("c0");
        expect(presented).toEqual([]);

        await drain(run, ops);

        expect(readBatch).toHaveBeenLastCalledWith("c1", "9");
        expect(presented).toEqual([["a", "b"]]);
    });

    it("discards the staged first page when the second answers a gap, and reseeds without presenting", async () => {
        const readBatch = vi
            .fn()
            .mockResolvedValueOnce(batch(["a"], "c1", true))
            .mockResolvedValueOnce({ reset: true });
        const { ops, presented } = opsOf(readBatch);
        const run = replayRun<string, Staged>("c0", new Map());

        await drain(run, ops);

        expect(ops.reseed).toHaveBeenCalledWith(run);
        expect(presented).toEqual([]);
        expect(run.committed).toBe("c0");
        expect(run.generation).toBe(1);
    });

    it("drops a batch that lands after the run ended, as a purge or a new generation ends it", async () => {
        let answer: (value: ReplayBatch<string>) => void = () => undefined;
        const readBatch = vi.fn(() => new Promise<ReplayBatch<string>>((resolve) => (answer = resolve)));
        const { ops, presented } = opsOf(readBatch);
        const run = replayRun<string, Staged>("c0", new Map());

        const drained = drain(run, ops);
        endRun(run);
        answer(batch(["a"], "c1", false));
        await drained;

        expect(presented).toEqual([]);
        expect(run.staged.size).toBe(0);
        expect(run.committed).toBe("c0");
    });

    it("runs one drain at a time and refuses a batch whose cursor does not move", async () => {
        const readBatch = vi.fn().mockResolvedValue(batch(["a"], "c0", true));
        const { ops } = opsOf(readBatch);
        const run = replayRun<string, Staged>("c0", new Map());

        const first = drain(run, ops);
        await drain(run, ops);

        await expect(first).rejects.toBeInstanceOf(ReplayBatchRefused);
        expect(readBatch).toHaveBeenCalledTimes(1);
    });
});
