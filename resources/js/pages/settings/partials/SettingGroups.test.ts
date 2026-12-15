// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SettingGroups from "./SettingGroups.vue";
import type { SettingGroupData } from "@/generated/types/core";

const groups: SettingGroupData[] = [
    {
        title: "Agents",
        settings: [
            {
                key: "agents.offline_minutes",
                label: "Minutes before offline",
                type: "number",
                value: 5,
                default: 5,
                isChanged: false,
            },
        ],
    },
    {
        title: "Memory",
        settings: [
            {
                key: "memory.weight",
                label: "Weight of a new memory",
                type: "number",
                value: 3,
                default: 3,
                isChanged: false,
            },
        ],
    },
];

function mounted(words: string) {
    return mount(SettingGroups, {
        props: { groups, words, noMatchText: "No setting holds these words.", saveLabel: "Save", resetLabel: "Reset" },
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
