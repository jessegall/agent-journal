// @vitest-environment happy-dom
import type { ReloadOptions } from "@inertiajs/core";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { Loader } from "./loaders";

const visits: ReloadOptions[] = [];
const replaceProp = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (options: ReloadOptions) => visits.push(options), replaceProp },
}));

const { load, LoaderCancelled } = await import("./loaders");
const records: Loader<{ id: string }, { title: string }> = { replyKey: "records" };

function tokenOf(visit: ReloadOptions): string {
    return (visit.data as { panelRead: string }).panelRead;
}

async function answer(visit: ReloadOptions, title: string): Promise<void> {
    const token = tokenOf(visit);
    const props = { records: { [token]: { token, status: "ok", value: { title } } } };
    await visit.onSuccess?.({ props } as unknown as Parameters<NonNullable<ReloadOptions["onSuccess"]>>[0]);
}

beforeEach(() => {
    visits.length = 0;
    replaceProp.mockClear();
});

describe("optional panel reads", () => {
    it("settles concurrent reads from different prop paths", async () => {
        const first = load(records, { id: "one" });
        const second = load(records, { id: "two" });

        expect(visits[0].only).toEqual([`records.${tokenOf(visits[0])}`]);
        expect(visits[0].only).not.toEqual(visits[1].only);
        expect(visits[0].preserveErrors).toBe(true);
        await answer(visits[1], "Second");
        await answer(visits[0], "First");

        await expect(first).resolves.toEqual({ status: "ok", value: { title: "First" } });
        await expect(second).resolves.toEqual({ status: "ok", value: { title: "Second" } });
        expect(replaceProp).toHaveBeenCalledWith(`records.${tokenOf(visits[0])}`, undefined);
    });

    it("leaves a cancelled read unshown", async () => {
        const pending = load(records, { id: "one" });
        visits[0].onCancel?.();

        await expect(pending).rejects.toBeInstanceOf(LoaderCancelled);
    });
});
