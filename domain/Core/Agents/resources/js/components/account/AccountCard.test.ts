// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import PageActionButton from "@components/button/PageActionButton.vue";
import ReportAge from "@components/feedback/ReportAge.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import UsageLimits from "@components/feedback/UsageLimits.vue";
import type { AccountCardData } from "@generated/types/agents";

vi.mock("@shared/useContextMenu", () => ({
    useMenuTarget: () => ({ mark: "a:1" }),
}));

const { default: AccountCard } = await import("./AccountCard.vue");
const { default: AccountName } = await import("./AccountName.vue");

const own: AccountCardData = {
    id: "1",
    name: "Home",
    line: "Codex",
    mark: { label: "Codex", markUrl: "/codex.svg", hasBrandColours: false },
    accountLimits: { limits: [{ label: "5 hours", percent: 22 }], reportedAt: "2026-12-30T10:00:00+00:00" },
    agents: { line: "None", working: [] },
    audience: "Only you",
    signIn: null,
    busy: null,
    contextMenu: { mark: "a:1" },
    sharing: null,
    renameUrl: "/rename",
};

const signedOut: AccountCardData["signIn"] = {
    label: "Signed out",
    tone: "warn",
    action: { label: "Sign in" } as NonNullable<AccountCardData["signIn"]>["action"],
};

function card(account: AccountCardData) {
    return shallowMount(AccountCard, {
        props: { account },
        global: { stubs: { AccountName: false, BaseButton: false } },
    });
}

describe("AccountCard", () => {
    it("shows the limits with the age of their report beside the plan", () => {
        const view = card(own);

        expect(view.findComponent(AccountName).exists()).toBe(true);
        expect(view.findComponent(UsageLimits).exists()).toBe(true);
        expect(view.findComponent(ReportAge).exists()).toBe(true);
        expect(view.findComponent(StateBadge).exists()).toBe(false);
    });

    it("shows a signed out account with its button in place of the limits", () => {
        const view = card({ ...own, signIn: signedOut });

        expect(view.findComponent(StateBadge).props("label")).toBe("Signed out");
        expect(view.findComponent(PageActionButton).props("action")).toEqual(signedOut?.action);
        expect(view.findComponent(UsageLimits).exists()).toBe(false);
    });

    it("says the provider is busy in place of the age of the report, and keeps the limits", () => {
        const until = new Date(Date.now() + 60_000).toISOString();
        const view = card({ ...own, busy: { label: "Codex is busy", until } });

        expect(view.findComponent(StateBadge).props("label")).toBe("Codex is busy");
        expect(view.findComponent(ReportAge).exists()).toBe(false);
        expect(view.findComponent(UsageLimits).exists()).toBe(true);
    });

    it("lets a busy provider go once it is too long ago", () => {
        const until = new Date(Date.now() - 1000).toISOString();

        expect(
            card({ ...own, busy: { label: "Codex is busy", until } })
                .findComponent(StateBadge)
                .exists(),
        ).toBe(false);
    });
});
