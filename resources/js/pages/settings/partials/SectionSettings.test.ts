// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SectionSettings from "./SectionSettings.vue";
import type { SettingData, SettingGroupData } from "@/generated/types/core";

function setting(key: string, label: string): SettingData {
    return {
        key,
        label,
        description: "What it does.",
        group: "agents",
        type: "number",
        value: 5,
        default: 5,
        defaultText: "5 steps",
        unit: "steps",
        isChanged: false,
    };
}

const memory: SettingGroupData = {
    key: "agents",
    title: "Memory",
    line: "What agents keep.",
    settings: [
        setting("memory.weight", "Weight of a new memory"),
        setting("memory.limit", "Memories read at the start"),
    ],
};

const skills: SettingGroupData = {
    key: "skills",
    title: "Skills",
    line: "How agents read their skills.",
    settings: [],
};

function mounted(section: SettingGroupData, words: string) {
    return mount(SectionSettings, {
        props: { section, words, noMatchText: "No setting holds these words.", emptyText: "No settings here yet." },
        global: {
            stubs: {
                SettingControl: { props: ["setting"], template: "<div data-setting-stub>{{ setting.label }}</div>" },
            },
        },
    });
}

describe("SectionSettings", () => {
    it("shows only the settings whose name holds the words", () => {
        const view = mounted(memory, "weight");

        expect(view.findAll("[data-setting-stub]").map((shown) => shown.text())).toEqual(["Weight of a new memory"]);
    });

    it("says so when no setting holds them", () => {
        const view = mounted(memory, "socket");

        expect(view.find("[data-settings-empty]").text()).toBe(view.props("noMatchText"));
    });

    it("says so when the section has no settings", () => {
        const view = mounted(skills, "");

        expect(view.find("[data-settings-empty]").text()).toBe(view.props("emptyText"));
    });
});
