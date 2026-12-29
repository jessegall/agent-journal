// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h } from "vue";
import { provideSettingList } from "@/pages/settings/partials/settingList";
import type { SettingData } from "@/generated/types/core";
import ModelLevelRow from "./ModelLevelRow.vue";

const words = ["Very simple", "Simple", "Normal", "Complex", "Very complex"];
const setting = { key: "models.claude.opus.level", label: "Opus", value: 4, isChanged: false } as SettingData;

describe("ModelLevelRow", () => {
    it("shows the model, the word for its level and the five levels", () => {
        const page = defineComponent(() => {
            provideSettingList({ changed: "Changed", saving: "Saving", saved: "Saved", reloadedProps: () => [] });

            return () => h(ModelLevelRow, { setting, words });
        });

        const row = mount(page);

        expect(row.text()).toContain("Opus");
        expect(row.text()).toContain("Complex");
        expect(row.findAll('[role="radio"]').map((level) => level.text())).toEqual(["1", "2", "3", "4", "5"]);
    });
});
