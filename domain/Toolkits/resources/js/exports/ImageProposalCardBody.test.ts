// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { ImageProposalCardData } from "@generated/types/toolkits";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { on: () => () => undefined },
    useForm: (data: { reason: string }) => {
        const form = reactive({ ...data, post: (href: string) => post(href, { reason: form.reason }) });

        return form;
    },
}));

const { default: ImageProposalCardBody } = await import("./ImageProposalCardBody.vue");

const action = (label: string) => ({
    label,
    href: `/actions/${label}`,
    method: "post",
    options: [],
    only: [],
    dialog: null,
    confirm: null,
    disabledReason: null,
    isDownload: false,
});

function mountCard(buttons: Partial<Record<"approve" | "decline", object>>) {
    const card = {
        proposal: {
            lines: { code: "RUN old\nRUN new", added: [2], removed: [1] },
            checkLine: "Check: tool --version",
            askedLine: "Asked by Ada",
            imagesLine: "Images: Web tools",
            availability: "Available to all images",
            downloadsLine: "Downloads are fetched again on every build",
            title: "New tool · tool",
            reason: "The tests need it.",
            note: null,
            approve: null,
            decline: null,
            ...buttons,
        },
    } as unknown as ImageProposalCardData;

    return mount(hosted(ImageProposalCardBody), { props: { card } });
}

describe("the card of a tool an agent proposed", () => {
    it("shows every line, who asks and why, and no buttons to who can't decide", () => {
        const view = mountCard({});

        expect(view.get("[data-proposal-lines]").text()).toContain("RUN old");
        expect(view.get("[data-proposal-lines]").text()).toContain("RUN new");
        expect(view.get("[data-proposal-reason]").text()).toBe("The tests need it.");
        expect(view.get("[data-proposal-asked]").text()).toBe("Asked by Ada");
        expect(view.get("[data-proposal-images]").text()).toBe("Images: Web tools");
        expect(view.findAll("button")).toHaveLength(0);
    });

    it("sends the reason with a denial", async () => {
        const view = mountCard({ approve: action("Approve"), decline: action("Deny") });

        await view.get("[data-proposal-why]").setValue("Not on this image.");
        await view.get("[data-proposal-decline]").trigger("click");

        expect(post.mock.calls[0]![0]).toBe("/actions/Deny");
        expect(post.mock.calls[0]![1]).toEqual({ reason: "Not on this image." });
    });
});
