// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ScriptVersionData } from "@generated/types/scripts";
import ScriptVersionText from "./ScriptVersionText.vue";

const VERSION = {
    number: 2,
    savedBy: "Ada",
    savedAt: "Today 10:00",
    isCurrent: false,
    source: "one\ntwo",
    sourceBefore: "one",
} as ScriptVersionData;

describe("ScriptVersionText", () => {
    it("opens from the keyboard too, and leaves what stands beside it to itself", async () => {
        const line = mount(ScriptVersionText, {
            props: { version: VERSION, isOpen: false, title: "Version 2", currentLabel: "Current" },
            slots: { default: "<button data-restore>Restore</button>" },
            attachTo: document.body,
        });

        const toggle = line.get("[data-script-version-toggle]");

        (toggle.element as HTMLElement).focus();

        expect(document.activeElement).toBe(toggle.element);
        expect(toggle.element.tagName).toBe("BUTTON");
        expect(toggle.attributes("aria-expanded")).toBe("false");

        await toggle.trigger("click");
        await line.get("[data-restore]").trigger("click");

        expect(line.emitted("toggle")).toHaveLength(1);

        line.unmount();
    });
});
