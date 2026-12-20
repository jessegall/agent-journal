// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import type { SettingData } from "@/generated/types/core";
import SettingValueForm from "./SettingValueForm.vue";

function offlineAfter(value: number): SettingData {
    return {
        key: "presence.offline_after_minutes",
        label: "Offline after",
        description: "An agent that does nothing for this long shows as offline.",
        group: "domain",
        type: "number",
        value,
        default: 15,
        defaultText: "15 minutes",
        unit: "minutes",
        choices: [],
        isChanged: value !== 15,
        resetLabel: "Reset to 15 minutes",
    };
}

function mounted(value: number) {
    return mount(SettingValueForm, {
        props: { setting: offlineAfter(value), invalid: false },
        attachTo: document.body,
    });
}

it("shows the default as the placeholder", () => {
    expect(mounted(15).get("input").attributes("placeholder")).toBe("15");
});

it("saves what was typed when Enter is pressed", async () => {
    const field = mounted(15);
    const input = field.get("input");

    await input.setValue("30");
    (input.element as HTMLInputElement).focus();
    await input.trigger("keydown", { key: "Enter" });

    expect(field.emitted("save")).toEqual([["30"]]);
});

it("puts the value back on Escape without saving", async () => {
    const field = mounted(15);
    const input = field.get("input");

    await input.setValue("0");
    await input.trigger("keydown", { key: "Escape" });
    await input.trigger("blur");

    expect((input.element as HTMLInputElement).value).toBe("15");
    expect(field.emitted("save")).toBeUndefined();
    expect(field.emitted("restore")).toHaveLength(1);
});

it("goes back to the default when a changed value is cleared", async () => {
    const field = mounted(30);
    const input = field.get("input");

    await input.setValue("");
    await input.trigger("blur");

    expect(field.emitted("reset")).toHaveLength(1);
    expect(field.emitted("save")).toBeUndefined();
});
