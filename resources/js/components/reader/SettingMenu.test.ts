// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { PageActionData, ReaderSettingData } from "@/generated/types/core";

const choose = vi.hoisted(() => vi.fn());

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));

const { default: SettingMenu } = await import("./SettingMenu.vue");

const setting: ReaderSettingData = {
    title: "Priority",
    mark: "priority",
    lockedBy: null,
    isSwitch: false,
    choices: ["High", "Low"].map((label, index) => ({
        label,
        action: { label } as PageActionData,
        isCurrent: index === 0,
        level: index === 0 ? 30 : 10,
        line: null,
    })),
};

describe("SettingMenu", () => {
    it("says the setting and its value, and runs the action of the value chosen", async () => {
        const view = mount(SettingMenu, { props: { setting }, attachTo: document.body });
        const button = view.get("button");

        expect(button.attributes("aria-label")).toBe("Priority: High");
        expect(button.text()).toContain("High");

        await button.trigger("click");
        await view.findAll('[role="menuitemradio"]')[1]!.trigger("click");

        expect(choose).toHaveBeenCalledWith(setting.choices[1]!.action, undefined, setting.title);
    });

    it("turns a switch with the choice that is not the value now", async () => {
        const choices = setting.choices.map((choice) => ({ ...choice, level: null }));
        const switched = { ...setting, title: "Takes new tasks", mark: null, isSwitch: true, choices };
        const view = mount(SettingMenu, { props: { setting: switched } });
        const button = view.get('[role="switch"]');

        expect(button.attributes("aria-checked")).toBe("true");

        await button.trigger("click");

        expect(choose).toHaveBeenCalledWith(choices[1]!.action, undefined, "Takes new tasks");
    });
});
