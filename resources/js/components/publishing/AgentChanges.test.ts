// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import AgentChanges from "./AgentChanges.vue";

describe("AgentChanges", () => {
    it("draws the agent's name and each file with its change and its lines", () => {
        const view = mount(AgentChanges, {
            props: {
                agent: {
                    actorId: "01JA",
                    name: "Ada",
                    files: [
                        { key: "home/AGENTS.md", path: "AGENTS.md", change: "Changed", size: "2 KB" },
                        { key: "home/SKILL.md", path: "skills/deploy/SKILL.md", change: "New", size: "1 KB" },
                    ],
                    note: null,
                    failure: null,
                    retry: null,
                },
            },
        });

        expect(view.text()).toContain("Ada");
        expect(view.findAll("[data-file-change]")).toHaveLength(2);
        expect(view.text()).toContain("Changed");
        expect(view.find("[data-agent-note]").exists()).toBe(false);
        expect(view.find("[data-delivery-failure]").exists()).toBe(false);
    });

    it("shows the lines of the file that is open, and asks for the file that is pressed", async () => {
        const view = mount(AgentChanges, {
            props: {
                agent: {
                    actorId: "01JA",
                    name: "Ada",
                    files: [{ key: "home/AGENTS.md", path: "AGENTS.md", change: "Changed", size: "2 KB" }],
                    note: null,
                    failure: null,
                    retry: null,
                },
                openedKey: "home/AGENTS.md",
                openedFile: { actorId: "01JA", key: "home/AGENTS.md", lines: "- old\n+ new" },
            },
        });

        expect(view.text()).toContain("+ new");

        await view.get("[data-text-piece-label]").trigger("click");

        expect(view.emitted("toggle")).toEqual([["home/AGENTS.md"]]);
    });

    it("says that the journal uses the agent itself and why its last delivery failed", () => {
        const view = mount(AgentChanges, {
            props: {
                agent: {
                    actorId: "01JA",
                    name: "Ada",
                    files: [],
                    note: "Used by the journal itself",
                    failure: "The disk is full.",
                    retry: null,
                },
            },
        });

        expect(view.find("[data-agent-note]").text()).toBe("Used by the journal itself");
        expect(view.find("[data-delivery-failure]").text()).toContain("The disk is full.");
    });
});
