// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import type { AccountCardData } from "@generated/types/agents";

vi.mock("@shared/useContextMenu", () => ({
    splitMark: () => ({}),
    useMenuTarget: () => ({ value: { mark: "" } }),
}));

const { default: AccountCard } = await import("./AccountCard.vue");

const sharing = {
    everyone: { title: "Available to", choices: [] },
    isForEveryone: false,
    users: [{ title: "Grace", choices: [{ action: { href: "/share/grace" } }] }],
} as unknown as NonNullable<AccountCardData["sharing"]>;
const own: AccountCardData = {
    id: "1",
    name: "Home",
    line: "Codex",
    mark: { label: "Codex", markUrl: "/codex.svg", hasBrandColours: false },
    state: "Signed in",
    accountLimits: null,
    agents: { line: "No agents", working: [] },
    models: "GPT",
    weeklyTokens: "0 tokens",
    audience: "You",
    contextMenu: { mark: "a:1" },
    sharing,
    renameUrl: "/rename",
};

function card(account: AccountCardData) {
    return shallowMount(AccountCard, { props: { account } });
}

describe("AccountCard", () => {
    it("shows sharing choices on the card, including the choices for selected users", () => {
        const view = card(own);

        const choices = view.findAllComponents(ReaderSettingSelect);

        expect(choices.map((choice) => choice.props("setting"))).toEqual([sharing.everyone, sharing.users[0]]);
    });

    it("shows only the everyone choice when the account is available to everyone", () => {
        const view = card({ ...own, sharing: { ...sharing, isForEveryone: true } });

        expect(view.find("[data-account-everyone]").exists()).toBe(true);
        expect(view.find("[data-account-user]").exists()).toBe(false);
    });

    it("leaves sharing controls out for someone the account was shared with", () => {
        const view = card({ ...own, sharing: null, contextMenu: null });

        expect(view.find("[data-account-sharing]").exists()).toBe(false);
    });
});
