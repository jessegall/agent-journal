// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ActionCard from "./ActionCard.vue";

describe("an action card", () => {
    it("is one button with its title and line, and hands the click on", async () => {
        const view = mount(ActionCard, { props: { icon: "github", title: "GitHub repository", line: "Cloned." } });

        expect(view.element.tagName).toBe("BUTTON");
        expect(view.text()).toContain("GitHub repository");
        await view.trigger("click");

        expect(view.emitted("click")).toHaveLength(1);
    });

    it("draws the slot's mark in place of an icon", () => {
        const view = mount(ActionCard, {
            props: { title: "Codex", line: "Sign in." },
            slots: { mark: '<i data-driver-mark></i>' },
        });

        expect(view.find("[data-driver-mark]").exists()).toBe(true);
    });
});
