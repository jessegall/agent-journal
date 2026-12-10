// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const sends: { url: string; body: unknown }[] = [];
const retries = vi.hoisted(() => ({ count: 0 }));
const state = vi.hoisted(() => ({ busy: false, uncertain: false }));

vi.mock("@shared/keyedPost", async () => {
    const { shallowRef } = await import("vue");

    return {
        useKeyedForm: () => ({
            form: { processing: false, errors: {} },
            uncertain: { get value() { return state.uncertain ? {} : undefined; } },
            checkingReceipt: shallowRef(false),
            busy: { get value() { return state.busy; } },
            retry: () => retries.count++,
            send: (url: string, body: unknown) => sends.push({ url, body }),
        }),
    };
});

const { default: SharePreviewSection } = await import("./SharePreviewSection.vue");

const preview = {
    rootReference: "doc 1",
    rootTitle: "Design",
    candidates: [],
    openProposals: [],
    savedPreview: { id: "p1", digest: "d", selectedIds: [], expiresAt: "2026-11-29T22:00:00Z" },
};

describe("the share preview part", () => {
    it("sends a confirmation, retries a lost one, and sends nothing while one is on its way", async () => {
        const view = mount(SharePreviewSection, { props: preview as never });
        const share = view.findAll("button").find((button) => button.text() === "Share");

        await share?.trigger("click");
        expect(sends).toHaveLength(1);
        expect(sends[0].body).toEqual({ previewId: "p1", previewDigest: "d", minutes: 10080 });

        state.busy = true;
        await share?.trigger("click");
        expect(sends).toHaveLength(1);
        expect(retries.count).toBe(0);

        state.uncertain = true;
        await share?.trigger("click");
        expect(sends).toHaveLength(1);
        expect(retries.count).toBe(1);
    });
});
