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

    it("keeps the JSON heading and code frame while replacing the skeleton with the reply", async () => {
        const view = mount(JsonView, {
            props: { heading: "Reply", text: null },
            global: { stubs: { CopyButton: true } },
        });
        const frame = view.get("[data-json-view='reply']").element;

        expect(view.attributes("aria-busy")).toBe("true");
        expect(view.get("h3").text()).toBe("Reply");
        expect(view.findAll(".skeleton-shimmer")).toHaveLength(5);

        await view.setProps({ text: JSON.stringify({ status: "ok" }) });

        expect(view.attributes("aria-busy")).toBe("false");
        expect(view.get("[data-json-view='reply']").element).toBe(frame);
        expect(view.find(".skeleton-shimmer").exists()).toBe(false);
        expect(view.get("[data-json-piece='key']").text()).toContain("status");
    });
});
