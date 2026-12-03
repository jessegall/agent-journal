// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Skills from "./Skills.vue";
import type { SkillReader, SkillRow } from "@library/CoreTypes";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='typeof href === \"string\" ? href : href.url'><slot /></a>" },
    router: { visit: () => undefined, on: () => () => undefined },
}));

const shell: SkillRow = {
    key: "journal-shell",
    description: "Read before running shell commands.",
    source: "Ships with the journal · Core",
    profileCount: 3,
    isOn: true,
    isAlwaysOn: false,
};
const memory: SkillRow = { ...shell, key: "journal-memory", description: "Read before keeping memories.", isOn: false };

const reader: SkillReader = {
    skill: memory,
    frontMatter: "name: journal-memory",
    bodyHtml: "<h1>Memory</h1>",
    profiles: [
        { profileKey: "agent", profileLabel: "Agent", access: "mandatory" },
        { profileKey: "writing-subagent", profileLabel: "Writing subagent", access: "access" },
    ],
};

describe("the Skills page", () => {
    it("links each skill to its own address, counts its profiles and marks one that is off", () => {
        const view = mount(Skills, { props: { skills: [shell, memory], shown: undefined } });

        expect(view.get("[data-skills] a").attributes("href")).toBe("/skills/journal-shell");
        expect(view.get("[data-list-page-row='journal-shell']").text()).toContain("3 profiles");
        expect(view.get("[data-list-page-row='journal-memory']").text()).toContain("Off");
    });

    it("offers to clear a search that matches nothing", async () => {
        vi.useFakeTimers();
        const view = mount(Skills, { props: { skills: [shell, memory], shown: undefined } });

        await view.get("[data-list-search]").setValue("nothing like it");
        vi.advanceTimersByTime(300);
        await view.vm.$nextTick();

        expect(view.find("[data-list-page-items]").exists()).toBe(false);
        expect(view.find("[data-list-page-no-match]").exists()).toBe(true);
        vi.useRealTimers();
    });

    it("reads a skill that is off but mandatory with a note naming who starts without it", () => {
        const view = mount(Skills, { props: { skills: [shell, memory], shown: reader } });

        expect(view.get("[data-skill-warning]").text()).toContain("an Agent starts without it");
        expect(view.get("[data-skill-front-matter]").text()).toBe("name: journal-memory");
    });
});
