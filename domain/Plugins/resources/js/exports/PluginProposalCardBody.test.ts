// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { PluginProposalCardData } from "@generated/types/plugins";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

const { default: PluginProposalCardBody } = await import("./PluginProposalCardBody.vue");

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

function mountCard(buttons: Partial<Record<"load" | "approve" | "review" | "refuse", object>>) {
    const card = {
        proposal: {
            reason: "It checks the code.",
            source: "github.com/ada/checks · v2.0.0",
            rights: ["Read files", "Run checks"],
            notices: ["Another address than the one it was added from"],
            load: null,
            approve: null,
            review: null,
            refuse: null,
            ...buttons,
        },
    } as unknown as PluginProposalCardData;

    return mount(hosted(PluginProposalCardBody), { props: { card } });
}

describe("the card of a plugin an agent proposed", () => {
    it("shows why, from where, what it may do more and what to look out for", () => {
        const view = mountCard({});

        expect(view.get("[data-proposal-reason]").text()).toBe("It checks the code.");
        expect(view.get("[data-proposal-rights]").text()).toBe("Read files · Run checks");
        expect(view.get("[data-proposal-notice]").text()).toContain("Another address");
        expect(view.findAll("button")).toHaveLength(0);
    });

    it("approves through the page", async () => {
        const view = mountCard({ approve: action("approve"), refuse: action("refuse") });

        await view.get("[data-proposal-approve]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0]![0]).toBe("/actions/approve");
        expect(view.find("[data-proposal-load]").exists()).toBe(false);
    });
});
