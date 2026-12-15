// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TitledSection from "@components/display/TitledSection.vue";

describe("TitledSection", () => {
    it("renders a heading with its count beside it and its aside at the end", () => {
        const view = mount(TitledSection, {
            props: { title: "Backups", level: 3, count: 3 },
            slots: { aside: "<button>Back up</button>" },
        });

        expect(view.get("section h3").text()).toBe("Backups");
        expect(view.get("[data-section-count]").text()).toBe("3");
        expect(view.get("header").text()).toBe("Backups3Back up");
    });
});
