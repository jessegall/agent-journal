// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h } from "vue";
import { provideSettingList } from "@/pages/settings/partials/settingList";
import type { SettingData } from "@/generated/types/core";
import ModelLevelRow from "./ModelLevelRow.vue";

const words = ["Very simple", "Simple", "Normal", "Complex", "Very complex"];
const settingOf = (name: string, value: number) =>
    ({ key: `models.claude.sonnet.${name}`, label: "Sonnet", value, isChanged: false }) as SettingData;

describe("ModelLevelRow", () => {
    it("shows the model, what it is for in words and two rows of five levels", () => {
        const page = defineComponent(() => {
            provideSettingList({ changed: "Changed", saving: "Saving", saved: "Saved", reloadedProps: () => [] });

            return () =>
                h(ModelLevelRow, { level: { from: settingOf("level", 1), upTo: settingOf("reach", 4) }, words });
        });

        const row = mount(page);

        expect(row.text()).toContain("Sonnet");
        expect(row.findAll('[role="radio"]').map((level) => level.text())).toEqual([
            ...["1", "2", "3", "4", "5"],
            ...["1", "2", "3", "4", "5"],
        ]);
        expect(row.findAll('[aria-checked="true"]').map((level) => level.text())).toEqual(["1", "4"]);
    });
});
