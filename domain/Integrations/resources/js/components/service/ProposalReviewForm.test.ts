// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ProposalReviewFormData } from "@generated/types/integrations";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    useForm: (values: object) => {
        const form = reactive({
            ...values,
            errors: {},
            processing: false,
            post: (href: string) => post(href, { ...form }),
        });

        return form;
    },
    usePage: () => ({ props: {} }),
}));

const { default: ProposalReviewForm } = await import("./ProposalReviewForm.vue");

const actionOf = (key: string, reason: string | null = null) => ({
    key,
    label: key,
    request: `GET /${key}`,
    description: "What it does",
    fields: [{ name: "sku", type: "Text" }],
    reason,
});

const proposalForm: ProposalReviewFormData = {
    name: "Stock",
    address: "https://api.stock.example/v1",
    reaches: [
        { value: "this_chat", label: "This chat" },
        { value: "all_chats", label: "All my chats" },
    ],
    groups: [
        { title: "At once", actions: [actionOf("stock"), actionOf("suppliers", "Needs another sign-in")] },
        { title: "Asks you", actions: [actionOf("order")] },
    ],
    approveHref: "/approve",
    refuseHref: "/refuse",
};

describe("ProposalReviewForm", () => {
    beforeEach(() => post.mockClear());

    it("approves the ticked actions for this chat unless another choice is made", async () => {
        const shown = mount(ProposalReviewForm, { props: { proposalForm } });
        const ticks = shown.findAll<HTMLInputElement>("[data-proposed-action] input");

        expect(ticks.map((tick) => tick.element.checked)).toEqual([true, false, true]);
        expect(ticks[1].element.disabled).toBe(true);

        await ticks[2].setValue(false);
        await shown.get("[data-proposal-approve]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/approve");
        expect(post.mock.calls[0][1]).toMatchObject({
            name: "Stock",
            reach: "this_chat",
            chosen: { isAll: true, except: ["order"] },
        });

        await shown.findAll('[role="radio"]')[1].trigger("click");
        await shown.get("[data-proposal-approve]").trigger("click");

        expect(post.mock.calls[1][1]).toMatchObject({ reach: "all_chats" });
    });

    it("shows what an action does and takes once it is opened, and denies", async () => {
        const shown = mount(ProposalReviewForm, { props: { proposalForm } });

        expect(shown.find("[data-action-details]").exists()).toBe(false);

        await shown.get("[data-action-more]").trigger("click");

        expect(shown.get("[data-action-details]").text()).toContain("sku");

        await shown.get("[data-proposal-refuse]").trigger("click");

        expect(post.mock.calls[0][0]).toBe("/refuse");
    });
});
