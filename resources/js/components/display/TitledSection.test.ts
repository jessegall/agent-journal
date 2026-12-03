// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TitledSection from "@components/display/TitledSection.vue";

describe("TitledSection", () => {
    it("renders a heading and puts its summary before the actions", () => {
        const view = mount(TitledSection, {
            props: { title: "Skills", level: 3 },
            slots: { summary: "2 active", actions: "<button>Add</button>" },
        });

        expect(view.get("section h3").text()).toBe("Skills");
        expect(view.get("header").text()).toBe("Skills2 activeAdd");
    });
});
