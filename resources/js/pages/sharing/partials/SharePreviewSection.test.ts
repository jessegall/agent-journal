// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const posts: { url: string; key: string }[] = [];
let processing = false;

vi.mock("@inertiajs/vue3", async (actual) => {
    const { reactive } = await import("vue");

    return {
        ...(await actual<typeof import("@inertiajs/vue3")>()),
        useForm: (values: Record<string, unknown>) =>
            reactive({
                ...values,
                errors: {},
                get processing() {
                    return processing;
                },
                post: (url: string, options: { headers?: Record<string, string> }) =>
                    posts.push({ url, key: options.headers?.["Idempotency-Key"] ?? "" }),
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
    it("sends the same key when the same confirmation is sent again, and nothing while one is on its way", async () => {
        const view = mount(SharePreviewSection, { props: preview as never });
        const share = view.findAll("button").find((button) => button.text() === "Share");

        await share?.trigger("click");
        await share?.trigger("click");
        expect(posts).toHaveLength(2);
        expect(posts[0].key).toBe(posts[1].key);

        processing = true;
        await share?.trigger("click");
        expect(posts).toHaveLength(2);
    });
});
