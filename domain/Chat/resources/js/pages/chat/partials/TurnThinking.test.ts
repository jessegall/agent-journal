// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { TurnThinkingData } from "@generated/types/chat";
import TurnThinking from "./TurnThinking.vue";

function thinkingOf(values: Partial<TurnThinkingData>): TurnThinkingData {
    return {
        agentId: "01agent",
        turnId: "01turn",
        revision: 1,
        text: "Adding the times.",
        isTruncated: false,
        status: "active",
        ...values,
    } as TurnThinkingData;
}

describe("TurnThinking", () => {
    it("shows the text folded under a label that says the turn still thinks", () => {
        const view = mount(TurnThinking, { props: { thinking: thinkingOf({}) } });

        expect(view.get("summary").text()).toBe("Thinking…");
        expect(view.get("details").attributes("open")).toBeUndefined();
        expect(view.get("pre").text()).toBe("Adding the times.");
    });

    it("keeps the viewer's open choice when the turn finishes and says when the text was cut", async () => {
        const view = mount(TurnThinking, { props: { thinking: thinkingOf({}) } });
        const details = view.get("details");
        (details.element as HTMLDetailsElement).open = true;
        await details.trigger("toggle");

        await view.setProps({ thinking: thinkingOf({ status: "completed", revision: 2, isTruncated: true }) });

        expect(view.get("summary").text()).toBe("Thinking");
        expect(view.get("details").attributes("open")).toBeDefined();
        expect(view.text()).toContain("Display limit reached");
    });

    it("shows nothing while a turn has no thinking text", () => {
        const view = mount(TurnThinking, { props: { thinking: thinkingOf({ text: "" }) } });

        expect(view.find("details").exists()).toBe(false);
    });
});
