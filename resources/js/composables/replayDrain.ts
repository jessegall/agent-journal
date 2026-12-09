/**
 * One drain of a change history up to the upper bound the server pinned on its first batch. Changes are staged in the
 * run alone and published only when the whole drain is committed, so an interrupted drain announces nothing.
 */
export type ReplayRun<C, S> = {
    // Raised to end this run: a purge or a reseed starts a new run object.
    generation: number;
    busy: boolean;
    // The cursor of the last committed drain; a new drain starts from it.
    committed: string;
    // The cursor of the next batch to read; a failed batch is read again from it.
    working: string;
    // The version the first batch of this drain answered; the server keeps the pinned bound in the cursor.
    upper: string | undefined;
    staged: S;
};

/**
 * One batch of changes, or the server's answer that the cursor is older than the kept changes.
 */
export type ReplayBatch<C> =
    | { reset: true }
    | { reset: false; changes: C[]; next: string; more: boolean; upper: string };

/**
 * What one consumer of a change history does at each step of a drain.
 */
export type ReplayOps<C, S, T> = {
    readBatch(cursor: string, upper: string | undefined): Promise<ReplayBatch<C>>;
    // Starts again from the authorized head: staged changes are discarded and nothing is announced.
    reseed(run: ReplayRun<C, S>): Promise<void>;
    // Stages the changes of one batch, once per change.
    reduce(staged: S, changes: C[]): void;
    // Publishes the staged changes at once, clears them, and answers what may be announced.
    commit(staged: S, upper: string): T;
    present(transitions: T): void;
};

export class ReplayBatchRefused extends Error {
    constructor(reason: string) {
        super(`The replay batch was refused: ${reason}.`);
    }
}

export function replayRun<C, S>(committed: string, staged: S): ReplayRun<C, S> {
    return { generation: 0, busy: false, committed, working: committed, upper: undefined, staged };
}

/**
 * Ends the run: a drain still reading drops what it read, and the next drain starts with a new run object.
 */
export function endRun<C, S>(run: ReplayRun<C, S>): void {
    run.generation++;
}

/**
 * Drains the history batch by batch to its pinned upper bound, yielding between batches. A transport failure keeps
 * the staged changes and the working cursor for a retry; a reset or an ended run discards them.
 */
export async function drain<C, S, T>(run: ReplayRun<C, S>, ops: ReplayOps<C, S, T>): Promise<void> {
    if (run.busy) {
        return;
    }

    run.busy = true;
    const generation = run.generation;

    try {
        while (generation === run.generation) {
            const batch = await ops.readBatch(run.working, run.upper);

            if (generation !== run.generation) {
                return;
            }

            if (batch.reset) {
                endRun(run);

                return await ops.reseed(run);
            }

            refuseStalledBatch(run, batch);
            run.upper ??= batch.upper;
            ops.reduce(run.staged, batch.changes);
            run.working = batch.next;

            if (batch.more) {
                await nextTask();
                continue;
            }

            const transitions = ops.commit(run.staged, run.upper);
            run.committed = run.working;
            run.upper = undefined;
            ops.present(transitions);

            return;
        }
    } finally {
        run.busy = false;
    }
}

/**
 * A batch that says more follows must move the cursor, or the drain would read it forever.
 */
function refuseStalledBatch<C, S>(run: ReplayRun<C, S>, batch: { next: string; more: boolean }): void {
    if (batch.more && batch.next === run.working) {
        throw new ReplayBatchRefused("the cursor did not move");
    }
}

function nextTask(): Promise<void> {
    return new Promise((resolve) => setTimeout(resolve, 0));
}
