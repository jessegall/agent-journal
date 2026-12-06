// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout, readerPage } from "@layouts/listPage.fixture";
import Skills from "./Index.vue";
import SkillReader from "./partials/SkillReader.vue";
import type { SkillPageTargetData, SkillItem } from "@shared/CoreTypes";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='typeof href === \"string\" ? href : href.url'><slot /></a>" },
    router: { visit: () => undefined, on: () => () => undefined },
}));

const shell: SkillItem = {
    key: "journal-shell",
    description: "Read before running shell commands.",
    source: "Ships with the journal · Core",
    profileCount: 3,
    isOn: true,
    isAlwaysOn: false,
};
const memory: SkillItem = { ...shell, key: "journal-memory", description: "Read before keeping memories.", isOn: false };

const target: SkillPageTargetData = {
    reader: readerPage("sample"),
    skill: memory,
    frontMatter: "name: journal-memory",
    bodyHtml: "<h1>Memory</h1>",
    profiles: [
        { profileKey: "agent", profileLabel: "Agent", access: "mandatory" },
        { profileKey: "writing-subagent", profileLabel: "Writing subagent", access: "access" },
    ],
};

const layout = listPageLayout({
    items: [
        { key: "journal-shell", label: "journal-shell", line: "3 profiles · Read before running shell commands.", href: "/skills/journal-shell", icon: null, mark: null, markLabel: null },
    ],
});

describe("the Skills page", () => {
    it("draws the skills its page object lays out, each at its own address", () => {
        const view = mount(Skills, { props: { layout } });

        expect(view.get("[data-skills] a").attributes("href")).toBe("/skills/journal-shell");
        expect(view.get("[data-list-page-row='journal-shell']").text()).toContain("3 profiles");
    });

    it("reads a skill that is off but mandatory with a note naming who starts without it", () => {
        const view = mount(SkillReader, { props: { target } });

        expect(view.get("[data-skill-warning]").text()).toContain("an Agent starts without it");
        expect(view.get("[data-skill-front-matter]").text()).toBe("name: journal-memory");
    });
});
