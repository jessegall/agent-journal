// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import ProjectSwitch from "./ProjectSwitch.vue";
import type { PageActionData } from "@generated/types/core";

const choose = vi.fn();

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose, linkOf: () => undefined }) }));

describe("ProjectSwitch", () => {
    it("runs its action when it is pressed and turns only once the server says so", async () => {
        const action = { label: "Turn off" } as PageActionData;
        const view = mount(ProjectSwitch, { props: { title: "Docker", state: { isOn: true, word: "On", action } } });
        const toggle = view.get("[role=switch]");

        await toggle.trigger("click");

        expect(choose).toHaveBeenCalledExactlyOnceWith(action);
        expect(toggle.attributes("aria-checked")).toBe("true");

        await view.setProps({ state: { isOn: false, word: "Off", action } });

        expect(toggle.attributes("aria-checked")).toBe("false");
        expect(view.text()).toContain("Off");
    });
});
