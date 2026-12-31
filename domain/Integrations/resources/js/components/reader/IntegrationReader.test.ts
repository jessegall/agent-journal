// @vitest-environment happy-dom
import type { RecordParts } from "@components/reader/shownRecord";
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { IntegrationOverviewData } from "@generated/types/integrations";
import type { RecordReaderData } from "@generated/types/core";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { on: () => () => undefined },
    usePage: () => ({ props: {} }),
}));

const { default: IntegrationReader } = await import("./IntegrationReader.vue");

const undo = { label: "Undo", href: "/undo" } as unknown as IntegrationOverviewData["versions"][number]["undo"];

const overview: IntegrationOverviewData = {
    state: "Sign in again",
    refusal: "Token refused",
    refusedAt: new Date().toISOString(),
    address: "https://api.stock.example/v1",
    signIn: "Secret",
    signInKey: { name: "Stock key", href: "/secrets/1" },
    actions: [{ key: "stock", label: "Get stock", request: "GET /stock", permission: "At once" }],
    versions: [
        { number: 2, title: "Version 2", change: "1 new", credit: "By Wren", at: new Date().toISOString(), undo },
        { number: 1, title: "Version 1", change: "Added", credit: "By Wren", at: new Date().toISOString(), undo: null },
    ],
    versionCount: 2,
    calls: [
        {
            id: "one",
            action: "Get stock",
            caller: "Wren · Restock",
            outcome: "refused",
            outcomeLabel: "Refused",
            at: new Date().toISOString(),
        },
    ],
    callCount: 48,
    callsHref: "/integrations/1/calls",
};

const show = (shown: IntegrationOverviewData) =>
    shallowMount(IntegrationReader, {
        props: {
            ...({} as RecordParts),
            reader: { title: "Stock", fields: [{}], sections: [{}] } as unknown as RecordReaderData,
            overview: shown,
            chats: null,
            skills: null,
        },
        global: {
            renderStubDefaultSlot: true,
            stubs: {
                RecordReader: {
                    props: ["reader"],
                    template: "<div :data-fields='reader.fields.length'><slot name='main' /></div>",
                },
                TitledSection: false,
                OverviewSection: false,
                OverviewActions: false,
                OverviewHistory: false,
                OverviewCalls: false,
                IntegrationFacts: false,
                FactList: false,
                FactItem: false,
                OverviewLine: false,
                VersionLine: false,
                CallLine: false,
                GhostButton: { props: ["href"], template: "<a :href='href'><slot /></a>" },
                PageActionButton: { props: ["action"], template: "<button>{{ action.label }}</button>" },
            },
        },
    });

describe("IntegrationReader", () => {
    it("shows the facts in one column, the history with one Undo and the way to every call", () => {
        const shown = show(overview);

        expect(shown.attributes("data-fields")).toBe("0");
        expect(shown.get("[data-integration-facts]").text()).toContain("Sign in again · Token refused");
        expect(shown.get("[data-sign-in-key]").attributes("href")).toBe("/secrets/1");
        expect(shown.get("[data-integration-actions]").text()).toContain("GET /stock");
        expect(shown.findAll("[data-integration-version]")).toHaveLength(2);
        expect(shown.findAll("[data-version-undo]")).toHaveLength(1);
        expect(shown.get("[data-all-calls]").attributes("href")).toBe("/integrations/1/calls");
    });

    it("leaves the calls out while there are none", () => {
        const shown = show({ ...overview, refusal: null, refusedAt: null, calls: [], callCount: 0 });

        expect(shown.find("[data-all-calls]").exists()).toBe(false);
        expect(shown.find(".text-tone-warn").exists()).toBe(false);
    });
});
