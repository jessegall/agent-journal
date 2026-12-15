// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SettingGroups from "./SettingGroups.vue";
import type { SettingData, SettingGroupData } from "@/generated/types/core";

function setting(key: string, label: string): SettingData {
    return {
        key,
        label,
        description: "What it does.",
        group: "memory",
        type: "number",
        value: 5,
        default: 5,
        defaultText: "5 steps",
        unit: "steps",
        isChanged: false,
    };
}

const groups: SettingGroupData[] = [
    {
        key: "agents_at_work",
        title: "Agents",
        line: "How long agents go on.",
        settings: [setting("agents.offline_minutes", "Minutes before offline")],
    },
    {
        key: "memory",
        title: "Memory",
        line: "What agents keep.",
        settings: [setting("memory.weight", "Weight of a new memory")],
    },
];

function mounted(words: string) {
    return mount(SettingGroups, {
        props: { groups, words, noMatchText: "No setting holds these words." },
        global: {
            stubs: {
                SettingControl: { props: ["setting"], template: "<div data-setting-stub>{{ setting.label }}</div>" },
            },
        },
    });
}

describe("SettingGroups", () => {
    it("shows only the settings whose name holds the words", () => {
        const view = mounted("weight");

        expect(view.findAll("[data-setting-stub]").map((setting) => setting.text())).toEqual([
            "Weight of a new memory",
        ]);
        expect(view.findAll("[data-setting-group]")).toHaveLength(1);
    });

    it("says so when no setting holds them", () => {
        const view = mounted("socket");

        expect(view.find("[data-settings-no-match]").exists()).toBe(true);
    });
});
