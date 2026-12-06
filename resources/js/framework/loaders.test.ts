import type { VisitOptions } from "@inertiajs/core";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { loaderTokenOf } from "./loaderTesting";

const visits: VisitOptions[] = [];
const replaced: string[] = [];
const shown = { props: {} as Record<string, unknown> };

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: VisitOptions) => visits.push(options),
        replaceProp: (name: string) => replaced.push(name),
    },
    usePage: () => shown,
}));

const { load, loadAfter, LoaderCancelled, LoaderFailed, LoaderReplyInvalid } = await import("./loaders");

const items = { key: "inbox.items", replyKey: "load_inbox_items" } as const;

function answer(options: VisitOptions, props: Record<string, unknown>): void {
    options.onSuccess?.({ props } as never);
}

describe("a loader call", () => {
    beforeEach(() => {
        visits.length = 0;
        replaced.length = 0;
    });

    it("reloads only its prop and the failure, keeping the page, and sends its key and input", () => {
        void load(items, { inboxId: "i-1", note: "crème" });

        expect(visits[0]).toMatchObject({
            only: ["load_inbox_items", "loaderFailure"],
            async: true,
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            preserveErrors: true,
        });
        expect((visits[0].headers as Record<string, string>)["X-Journal-Loader"]).toBe("inbox.items");
        expect(loaderTokenOf(visits[0])).toMatch(/^[A-Za-z0-9_-]{1,64}$/);
    });

    it("settles each call with its own answer when answers come out of order, and drops both keys", async () => {
        const first = load(items, { inboxId: "i-1" });
        const second = load(items, { inboxId: "i-2" });

        answer(visits[1], { load_inbox_items: { token: loaderTokenOf(visits[1]), status: "ok", value: "second" } });
        answer(visits[0], { load_inbox_items: { token: loaderTokenOf(visits[0]), status: "ok", value: "first" } });

        expect(await first).toEqual({ status: "ok", value: "first" });
        expect(await second).toEqual({ status: "ok", value: "second" });
        expect(replaced).toEqual(["load_inbox_items", "loaderFailure", "load_inbox_items", "loaderFailure"]);
    });

    it("settles invalid with its field errors and unavailable alike for every reason", async () => {
        const invalid = load(items, { inboxId: "" });
        const unavailable = load(items, { inboxId: "gone" });

        answer(visits[0], {
            loaderFailure: { token: loaderTokenOf(visits[0]), status: "invalid", errors: { inboxId: "Required." } },
        });
        answer(visits[1], { loaderFailure: { token: loaderTokenOf(visits[1]), status: "unavailable" } });

        expect(await invalid).toEqual({ status: "invalid", errors: { inboxId: "Required." } });
        expect(await unavailable).toEqual({ status: "unavailable" });
    });

    it("still reads its answer when the page keeps form errors", async () => {
        const call = load(items, { inboxId: "i-1" });
        shown.props = {
            errors: { body: "Too long." },
            load_inbox_items: { token: loaderTokenOf(visits[0]), status: "ok", value: 1 },
        };

        visits[0].onError?.({ body: "Too long." });

        expect(await call).toEqual({ status: "ok", value: 1 });
    });

    it.each([{ status: "ok" }, { status: "invalid", errors: { inboxId: false } }, { status: "unexpected" }])(
        "rejects a malformed reply with the matching token",
        async (reply) => {
            const call = load(items, { inboxId: "i-1" });
            answer(visits[0], { load_inbox_items: { token: loaderTokenOf(visits[0]), ...reply } });

            await expect(call).rejects.toBeInstanceOf(LoaderReplyInvalid);
        },
    );

    it("rejects an answer with no call token as malformed", async () => {
        const call = load(items, { inboxId: "i-1" });
        answer(visits[0], { load_inbox_items: { status: "ok", value: 1 } });

        await expect(call).rejects.toBeInstanceOf(LoaderReplyInvalid);
    });

    it("rejects with LoaderCancelled when its visit finishes with its answer dropped, and once only after an answer", async () => {
        const dropped = load(items, { inboxId: "i-1" });
        const answered = load(items, { inboxId: "i-2" });

        visits[0].onFinish?.({} as never);
        answer(visits[1], { load_inbox_items: { token: loaderTokenOf(visits[1]), status: "ok", value: 2 } });
        visits[1].onFinish?.({} as never);

        await expect(dropped).rejects.toBeInstanceOf(LoaderCancelled);
        expect(await answered).toEqual({ status: "ok", value: 2 });
    });

    it("rejects with LoaderFailed on a server error or no answer, and with LoaderCancelled on leaving", async () => {
        const broken = load(items, { inboxId: "i-1" });
        const lost = load(items, { inboxId: "i-2" });
        const left = load(items, { inboxId: "i-3" });

        visits[0].onHttpException?.({ status: 500 } as never);
        visits[1].onNetworkError?.({} as never);
        visits[2].onCancel?.();

        await expect(broken).rejects.toEqual(new LoaderFailed(500));
        await expect(lost).rejects.toEqual(new LoaderFailed(null));
        await expect(left).rejects.toBeInstanceOf(LoaderCancelled);
    });

    it("rides on a write and settles from the page its redirect lands on", async () => {
        const posted: VisitOptions[] = [];
        const call = loadAfter(items, { inboxId: "i-1" }, (options) => posted.push(options));

        answer(posted[0], { load_inbox_items: { token: loaderTokenOf(posted[0]), status: "ok", value: "head" } });

        expect(await call).toEqual({ status: "ok", value: "head" });
        expect(visits).toEqual([]);
    });
});
