// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FoundText from "./FoundText.vue";

describe("FoundText", () => {
    it("shows who wrote it, where it stands, when and each word marked", () => {
        const view = mount(FoundText, {
            props: {
                writer: "Ada Lovelace",
                place: "Invoices",
                placeIcon: "speech",
                at: "2026-03-02T10:00:00+00:00",
                sentence: "The VAT rounding is wrong.",
                words: ["rounding", "vat"],
            },
        });

        expect(view.get("[data-found-writer]").text()).toBe("Ada Lovelace");
        expect(view.get("[data-found-place]").text()).toBe("Invoices");
        expect(view.find("time").exists()).toBe(true);
        expect(view.findAll("mark").map((mark) => mark.text())).toEqual(["VAT", "rounding"]);
    });

    it("leaves out the writer of a text that nobody wrote", () => {
        const view = mount(FoundText, { props: { place: "Fix the page", placeIcon: "records", sentence: "Focus" } });

        expect(view.find("[data-found-writer]").exists()).toBe(false);
        expect(view.get("[data-found-place]").text()).toBe("Fix the page");
    });
});
