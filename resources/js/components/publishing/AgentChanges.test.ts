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
                        { path: "AGENTS.md", change: "Changed", size: "2 KB", lines: "- old\n+ new" },
                        { path: "skills/deploy/SKILL.md", change: "New", size: "1 KB", lines: "+ # Deploy" },
                    ],
                },
            },
        });

        expect(view.text()).toContain("Ada");
        expect(view.findAll("[data-file-change]")).toHaveLength(2);
        expect(view.text()).toContain("Changed");
    });
});
