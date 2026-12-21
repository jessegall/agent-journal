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

        expect(choose).toHaveBeenCalledWith(setting.choices[1]!.action);
    });

    it("is its mark alone on a line, and names whose it is", () => {
        const view = mount(SettingMenu, { props: { setting, markOnly: true, subject: "Fix the bell" } });

        expect(view.get("button").text()).toBe("");
        expect(view.get("button").attributes("aria-label")).toBe("Priority of Fix the bell: High");
        expect(view.get("[data-level-mark]").attributes("data-level-mark")).toBe("30");
    });
});
