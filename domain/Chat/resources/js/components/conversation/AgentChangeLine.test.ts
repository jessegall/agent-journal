// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Icon from "@components/icon/Icon.vue";
import type { AgentChangeData } from "@generated/types/chat";
import AgentChangeLine from "./AgentChangeLine.vue";

const choose = vi.hoisted(() => vi.fn());

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));

const queued: AgentChangeData = {
    text: "Model · Opus 5.6 · High",
    state: "queued",
    mark: null,
    label: "Queued",
    action: null,
    usedUpUntil: null,
    reportedRecord: null,
    reporter: null,
};

function draw(change: Partial<AgentChangeData> = {}) {
    return mount(AgentChangeLine, { props: { change: { ...queued, ...change } } });
}

describe("AgentChangeLine", () => {
    it("says what the agent goes on with, and that it waits", () => {
        const line = draw();

        expect(line.text()).toContain("Model · Opus 5.6 · High");
        expect(line.text()).toContain("Queued");
        expect(line.find(".spinner").exists()).toBe(false);
    });

    it("writes when the account before has usage again in the time of who reads it", () => {
        const usedUpUntil = new Date(2027, 0, 3, 14, 5).toISOString();
        const line = draw({ text: "Codex · No usage left on Claude Code", usedUpUntil });

        expect(line.text()).toMatch(/No usage left on Claude Code .*14:05/);
    });

    it("turns while the agent starts and says so to a screen reader once it is ready", () => {
        expect(draw({ state: "starting", label: null }).find(".spinner").exists()).toBe(true);
        const ready = draw({ state: "ready", label: null });
        expect(ready.get(".sr-only").text()).toBe("Ready");
        expect(ready.getComponent(Icon).props("name")).toBe("tick");
    });

    it("offers what helps when the agent could not start on it", async () => {
        const action = { label: "Sign in" } as AgentChangeData["action"];
        const line = draw({ state: "failed", label: "Signed out", action });

        await line.get("button").trigger("click");

        expect(line.text()).toContain("Signed out");
        expect(line.getComponent(Icon).props("name")).toBe("close");
        expect(choose).toHaveBeenCalledWith(action);
    });
});
