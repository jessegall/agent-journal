// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import DangerZone from "./DangerZone.vue";

describe("the danger zone", () => {
    it("shows its title and line with the action beside them", () => {
        const view = mount(DangerZone, {
            props: { title: "Factory reset", line: "Removes everything." },
            slots: { action: "<button>Reset</button>" },
        });

        expect(view.get("h3").text()).toBe("Factory reset");
        expect(view.get("p").text()).toBe("Removes everything.");
        expect(view.get("button").text()).toBe("Reset");
    });
});
