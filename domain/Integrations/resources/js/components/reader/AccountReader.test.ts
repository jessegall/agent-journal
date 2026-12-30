// @vitest-environment happy-dom
import type { RecordParts } from "@components/reader/shownRecord";
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AccountChatsData, AccountUpdatesData } from "@generated/types/integrations";
import type { RecordReaderData } from "@generated/types/core";

const chosen: string[] = [];

vi.mock("@shared/usePageActions", () => ({
    useHostedActions: () => ({ choose: (action: { label: string }) => chosen.push(action.label) }),
}));

const { default: AccountReader } = await import("./AccountReader.vue");

const choice = (label: string) => ({ label, href: `/${label}` }) as unknown as AccountUpdatesData["turn"];

const requested: AccountUpdatesData = {
    isRequested: true,
    isOn: false,
    word: "Off",
    choices: [choice("No"), choice("Yes")],
    turn: choice("Yes"),
};

const chosenBefore: AccountUpdatesData = {
    ...requested,
    isRequested: false,
    isOn: true,
    word: "On",
    turn: choice("No"),
};

const chats: AccountChatsData = {
    newChats: "Off",
    choices: [],
    lines: [],
    count: 0,
    requests: [],
    grants: [],
    updates: null,
    notice: null,
};

const show = (values: Partial<AccountChatsData>) =>
    mount(AccountReader, {
        props: {
            ...({} as RecordParts),
            reader: { title: "GitHub" } as unknown as RecordReaderData,
            chats: { ...chats, ...values },
        },
        global: {
            stubs: {
                RecordReader: { template: "<div><slot name='main' /></div>" },
                AccessControl: true,
                AccountChats: true,
            },
        },
    });

beforeEach(() => {
    chosen.length = 0;
});

describe("AccountReader", () => {
    it("shows the question once and sends the choice", async () => {
        await show({ updates: requested }).findAll("[data-update-question] button").at(1)!.trigger("click");

        expect(chosen).toEqual(["Yes"]);
        expect(show({ updates: chosenBefore }).find("[data-update-question]").exists()).toBe(false);
    });

    it("turns updates off again with the switch", async () => {
        const toggle = show({ updates: chosenBefore }).get("[data-update-switch] [role='switch']");

        expect(toggle.attributes("aria-checked")).toBe("true");

        await toggle.trigger("click");

        expect(chosen).toEqual(["No"]);
    });

    it("shows nothing on updates for an account without a request", () => {
        expect(show({}).find("[data-update-switch]").exists()).toBe(false);
    });

    it("shows that the service is off for the whole journal", () => {
        const notice = "Off for the whole journal";

        expect(show({ notice }).get("[data-service-off]").text()).toContain(notice);
        expect(show({}).find("[data-service-off]").exists()).toBe(false);
    });
});
