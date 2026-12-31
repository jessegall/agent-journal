// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { AgentAccountChoiceData } from "@generated/types/chat";
import AgentAccountItems from "./AgentAccountItems.vue";

function account(id: string, shown: Partial<AgentAccountChoiceData> = {}): AgentAccountChoiceData {
    return {
        id,
        label: id,
        driver: "claude",
        mark: null,
        models: [{ key: "opus", label: "Opus" }],
        efforts: [],
        usage: null,
        note: null,
        lockedBy: null,
        ...shown,
    } as unknown as AgentAccountChoiceData;
}

function itemsOf(...accounts: AgentAccountChoiceData[]) {
    const chosen = { account: "work", model: "opus" };

    return mount(AgentAccountItems, { props: { accounts, chosen, modelLabel: "Opus" } });
}

describe("AgentAccountItems", () => {
    it("names the model in use and how much of each account is used", () => {
        const items = itemsOf(account("work", { usage: "12% used" }), account("home", { usage: "80% used" }));
        const [work, home] = items.findAll("[data-menu-submenu]");

        expect(work.text()).toContain("Opus · 12% used");
        expect(home.text()).toContain("80% used");
    });

    it("says why an account cannot be chosen, and opens no models for it", () => {
        const items = itemsOf(account("work"), account("home", { lockedBy: "Only in Docker" }));
        const locked = items.get("[data-locked-account]");

        expect(locked.text()).toContain("Only in Docker");
        expect(locked.attributes("disabled")).toBeDefined();
        expect(items.findAll("[data-menu-submenu]")).toHaveLength(1);
    });
});
