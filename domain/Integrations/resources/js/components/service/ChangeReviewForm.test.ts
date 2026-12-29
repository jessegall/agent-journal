// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChangedActionData, ChangeReviewFormData } from "@generated/types/integrations";

const post = vi.fn();
const choose = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    useForm: () => reactive({ processing: false, post: (href: string) => post(href) }),
    usePage: () => ({ props: {} }),
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));

const { default: ChangeReviewForm } = await import("./ChangeReviewForm.vue");

const actionOf = (key: string, change: string | null, lines: ChangedActionData["lines"] = []): ChangedActionData => ({
    key,
    label: key,
    request: `POST /${key}`,
    runs: "Asks you",
    change,
    isRemoved: change === "Removed",
    isOpen: change === "Changed",
    lines,
});

const changeForm: ChangeReviewFormData = {
    name: { text: "Stock", previous: null },
    address: { text: "https://api.stock.example/v2", previous: "https://api.stock.example/v1" },
    changes: [
        actionOf("order", "Changed", [
            { text: "Text", change: "removed", name: "size" },
            { text: "Whole number", change: "added", name: "size" },
        ]),
        actionOf("cancel", "Removed"),
    ],
    unchanged: [actionOf("stock", null)],
    unchangedLabel: "1 unchanged",
    endsAllowAll: true,
    notice: null,
    canApprove: true,
    approveHref: "/approve",
    refuseHref: "/refuse",
};

describe("ChangeReviewForm", () => {
    beforeEach(() => {
        post.mockClear();
        choose.mockClear();
    });

    it("shows the old beside the new, and the unchanged actions on request", async () => {
        const shown = mount(ChangeReviewForm, { props: { changeForm } });

        expect(shown.get("del").text()).toBe("https://api.stock.example/v1");
        expect(shown.get("ins").text()).toBe("https://api.stock.example/v2");
        expect(shown.get('[data-changed-action="order"] .removed-words').text()).toContain("Text");
        expect(shown.get('[data-changed-action="order"]').text()).toContain("\u00a0· Asks you");
        expect(shown.text()).not.toContain("&nbsp;");
        expect(shown.get('[data-changed-action="order"] .added-words').text()).toContain("Whole number");
        expect(shown.text()).toContain('Turns off "Without asking"');
        expect(shown.find('[data-changed-action="stock"]').exists()).toBe(false);

        await shown.get("[data-unchanged-actions]").trigger("click");

        expect(shown.find('[data-changed-action="stock"]').exists()).toBe(true);
    });

    it("approves and denies", async () => {
        const shown = mount(ChangeReviewForm, { props: { changeForm } });

        await shown.get("[data-change-approve]").trigger("click");
        await shown.get("[data-change-refuse]").trigger("click");

        expect(post.mock.calls).toEqual([["/approve"], ["/refuse"]]);
    });

    it("can only be closed once a newer change came, which one button opens", async () => {
        const next = { label: "Show new" } as NonNullable<ChangeReviewFormData["notice"]>["next"];
        const replaced = { ...changeForm, canApprove: false, notice: { text: "Changed by Wren", time: null, next } };
        const shown = mount(ChangeReviewForm, { props: { changeForm: replaced } });

        expect(shown.find("[data-change-refuse]").exists()).toBe(false);
        expect(shown.find("[data-change-close]").exists()).toBe(true);

        await shown.get("[data-change-approve]").trigger("click");
        await shown.get("[data-change-show-new]").trigger("click");

        expect(post).not.toHaveBeenCalled();
        expect(choose).toHaveBeenCalledWith(next);
    });
});
