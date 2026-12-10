// @vitest-environment happy-dom
import { HttpResponseError } from "@inertiajs/core";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { effectScope, ref, shallowRef } from "vue";

type Read = { url: string; resolve: (value: unknown) => void; reject: (error: unknown) => void; cancelled: boolean };

const reads: Read[] = [];
const purges = new Set<() => void>();
const scope = shallowRef<{ viewerId: string } | null>({ viewerId: "owner" });
const generation = ref(0);
const closers: Array<() => void> = [];

vi.mock("@inertiajs/vue3", () => ({
    useHttp: () => {
        const own: Read[] = [];

        return {
            response: null,
            cancel: () => own.forEach((read) => (read.cancelled = true)),
            get: (url: string) => new Promise((resolve, reject) => {
                const read = { url, resolve, reject, cancelled: false };
                own.push(read);
                reads.push(read);
            }),
        };
    },
}));

vi.mock("@shared/projectHeaders", () => ({ currentProjectHeaders: () => ({}) }));

vi.mock("@shared/protectedView", () => ({
    acceptedViewScope: scope,
    protectedViewGeneration: generation,
    onPurge: (cleanup: () => void) => {
        purges.add(cleanup);

        return () => purges.delete(cleanup);
    },
}));

const { usePanelRecord } = await import("./usePanelRecord");

type PanelRecord = { title: string };

function isRecord(value: unknown): value is PanelRecord {
    return typeof value === "object" && value !== null && typeof (value as PanelRecord).title === "string";
}

function mounted(key = "12") {
    const recordKey = ref(key);
    const run = effectScope();
    const panel = run.run(() => usePanelRecord((record) => `/documents/${record}/panel`, () => recordKey.value, isRecord))!;

    closers.push(() => run.stop());

    return { panel, recordKey, close: () => run.stop() };
}

function denied(status: number): HttpResponseError {
    return new HttpResponseError("denied", { status, data: "", headers: {} });
}

const settled = () => new Promise((resolve) => setTimeout(resolve));

describe("usePanelRecord", () => {
    beforeEach(() => {
        closers.splice(0).forEach((close) => close());
        reads.length = 0;
        purges.clear();
        scope.value = { viewerId: "owner" };
        generation.value = 0;
    });

    it("shows a valid record, shows Retry for a malformed reply and reads again on retry", async () => {
        const { panel } = mounted();
        reads[0].resolve({ wrong: true });
        await settled();
        expect(panel.status.value).toBe("failed");

        panel.retry();
        reads[1].resolve({ title: "Published" });
        await settled();
        expect(panel.status.value).toBe("shown");
        expect(panel.shown.value).toEqual({ title: "Published" });
    });

    it("shows a refused or missing record as unavailable, and a server failure as failed", async () => {
        const refused = mounted();
        reads[0].reject(denied(403));
        const missing = mounted();
        reads[1].resolve(null);
        const broken = mounted();
        reads[2].reject(denied(500));
        await settled();

        expect([refused, missing, broken].map(({ panel }) => panel.status.value))
            .toEqual(["unavailable", "unavailable", "failed"]);
    });

    it("clears the shown record at once on a purge", async () => {
        const { panel } = mounted();
        reads[0].resolve({ title: "Published" });
        await settled();

        purges.forEach((purge) => purge());

        expect(panel.shown.value).toBeNull();
        expect(panel.status.value).toBe("hidden");
    });

    it("cancels the read when the panel closes before it loads, and the late reply stays hidden", async () => {
        const { panel, close } = mounted();
        close();
        reads[0].resolve({ title: "Late" });
        await settled();

        expect(reads[0].cancelled).toBe(true);
        expect(panel.shown.value).toBeNull();
    });

    it("hides on loss, stays hidden through a late old reply and rereads after an accepted recovery", async () => {
        const { panel } = mounted();
        reads[0].resolve({ title: "Before" });
        await settled();

        scope.value = null;
        expect(panel.status.value).toBe("hidden");
        expect(reads).toHaveLength(1);

        scope.value = { viewerId: "owner" };
        reads[1].resolve({ title: "After" });
        await settled();
        expect(panel.shown.value).toEqual({ title: "After" });
    });

    it("drops a reply that arrives after the protected view moved on", async () => {
        const { panel } = mounted();
        generation.value++;
        reads[0].resolve({ title: "Old" });
        await settled();

        expect(panel.status.value).toBe("loading");
        expect(panel.shown.value).toBeNull();
    });
});
