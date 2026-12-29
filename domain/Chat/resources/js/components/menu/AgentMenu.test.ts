// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { AgentAccountChoiceData } from "@generated/types/chat";
import AgentMenu from "./AgentMenu.vue";

function account(id: string): AgentAccountChoiceData {
    return {
        id,
        label: id,
        driver: "claude",
        mark: null,
        models: [{ key: "opus", label: "Opus" }],
        efforts: [{ key: "medium", label: "Medium" }],
    } as unknown as AgentAccountChoiceData;
}

function buttonFor(accounts: AgentAccountChoiceData[]): string {
    const chosen = { account: "work", model: "opus", effort: "medium" };
    const view = mount(AgentMenu, { props: { accounts, chosen } });

    return view.get("[data-agent-menu-trigger]").text().replace(/\s+/g, " ");
}

describe("AgentMenu", () => {
    it("names the model, then the effort", () => {
        expect(buttonFor([account("work")])).toBe("OpusMedium");
    });

    it("names the account last, and only when the driver has more than one", () => {
        expect(buttonFor([account("work"), account("home")])).toBe("OpusMedium · work");
    });
});
