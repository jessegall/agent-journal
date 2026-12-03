// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import JsonView from "@components/Text/JsonView.vue";

describe("JsonView", () => {
    it("draws a value the journal masked as the masked mark and leaves every other value as it is", () => {
        const view = mount(JsonView, {
            props: { heading: "Payload", text: '{"password":"[masked]","title":"Plan"}', maskedMark: "[masked]" },
        });

        expect(view.findAll("[data-masked]")).toHaveLength(1);
        expect(view.text()).toContain('"Plan"');
        expect(view.text()).not.toContain('"[masked]"');
    });

    it("draws the masked text as a plain string when no mark is given", () => {
        const view = mount(JsonView, { props: { heading: "Answer", text: '{"note":"[masked]"}' } });

        expect([view.findAll("[data-masked]").length, view.text().includes('"[masked]"')]).toEqual([0, true]);
    });
});
