// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ProfileSkills from "./ProfileSkills.vue";
import type { ProfileSkillList as ProfileSkillsData } from "@generated/types/profiles";
import type { SkillItem } from "@shared/CoreTypes";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit: () => undefined, on: () => () => undefined },
}));

const listedSkill: SkillItem = {
    key: "journal-memory",
    description: "Read before keeping memories.",
    source: "Ships with the journal · Memory",
    profileCount: 1,
    isOn: false,
    isAlwaysOn: false,
};

describe("a profile's skills", () => {
    it("lists each skill given and says when a mandatory one is off", () => {
        const skills: ProfileSkillsData = { given: [{ skill: listedSkill, access: "mandatory" }], addable: [] };
        const view = mount(ProfileSkills, { props: { profileKey: "agent", profileLabel: "Agent", skills } });

        expect(view.find("[data-profile-skill='journal-memory']").exists()).toBe(true);
        expect(view.get("[role='note']").text()).toContain("an Agent starts without it");
        expect(view.text()).toContain("1 mandatory · 0 with access");
    });
});
