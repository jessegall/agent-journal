// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import type { AccountCardData } from "@generated/types/agents";

const opened = ref<{ reference: { recordId: string } } | null>(null);
const close = vi.fn();
const choose = vi.fn();

vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ opened, close }) }));
vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));
vi.mock("@shared/useContextMenu", () => ({
    splitMark: () => ({}),
    useMenuTarget: () => ({ value: { mark: "" } }),
}));

const { default: AccountCard } = await import("./AccountCard.vue");

const settings = { label: "Settings" };
const own = { id: "1", name: "Home", settings, contextMenu: { mark: "a:1" } } as unknown as AccountCardData;

function card(account: AccountCardData) {
    return shallowMount(AccountCard, { props: { account } });
}

describe("AccountCard", () => {
    it("opens the settings of the account on a press", async () => {
        const view = card(own);

        await view.getComponent("[data-account-open]").trigger("click");

        expect(choose).toHaveBeenCalledWith(settings);
    });

    it("is no button for someone the account was shared with", () => {
        const view = card({ ...own, settings: null, contextMenu: null });

        expect(view.find("[data-account-open]").exists()).toBe(false);
    });

    it("closes the dialog about its account once the account is gone, and no other", () => {
        opened.value = { reference: { recordId: "2" } };
        card(own).unmount();
        expect(close).not.toHaveBeenCalled();

        opened.value = { reference: { recordId: "1" } };
        card(own).unmount();
        expect(close).toHaveBeenCalledOnce();
    });
});
