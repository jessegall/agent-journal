// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { IntegrationCallListData } from "@generated/types/integrations";

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    usePage: () => ({ props: {} }),
}));

const { default: CallsReader } = await import("./CallsReader.vue");

const callAt = (id: string, at: string): IntegrationCallListData["calls"][number] => ({
    id,
    action: "Get stock",
    caller: "Wren · Restock",
    outcome: "done",
    outcomeLabel: "Done",
    at,
});

describe("CallsReader", () => {
    it("puts the calls under their days, with the way back", () => {
        const now = Date.now();
        const callList = {
            backHref: "/integrations/1",
            backLabel: "Stock",
            calls: [
                callAt("one", new Date(now).toISOString()),
                callAt("two", new Date(now).toISOString()),
                callAt("three", new Date(now - 3 * 86_400_000).toISOString()),
            ],
            filters: {},
            pager: { page: 1, lastPage: 1 },
        } as unknown as IntegrationCallListData;

        const shown = shallowMount(CallsReader, {
            props: { callList },
            global: {
                stubs: {
                    Reader: { template: "<div><slot name='header' /><slot /></div>" },
                    CallLine: false,
                    OverviewLine: false,
                },
            },
        });

        const days = shown.findAll("[data-call-day]");

        expect(days).toHaveLength(2);
        expect(days[0]!.findAll("[data-integration-call]")).toHaveLength(2);
        expect(shown.get("[data-calls-back]").attributes("href")).toBe("/integrations/1");
    });
});
