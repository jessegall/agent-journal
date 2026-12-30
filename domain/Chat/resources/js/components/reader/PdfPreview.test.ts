// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: PdfPreview } = await import("./PdfPreview.vue");

describe("PdfPreview", () => {
    it("shows the first page, and turns to the next and back", async () => {
        const view = mount(PdfPreview, { props: { src: "/files/u1/content", name: "invoice.pdf" } });

        expect(view.get("[data-pdf-frame]").attributes("src")).toBe(
            "/files/u1/content#page=1&toolbar=0&navpanes=0&view=FitH",
        );
        expect(view.get("[data-pdf-previous]").attributes("disabled")).toBeDefined();

        await view.get("[data-pdf-next]").trigger("click");

        expect(view.get("[data-pdf-frame]").attributes("src")).toBe(
            "/files/u1/content#page=2&toolbar=0&navpanes=0&view=FitH",
        );

        await view.get("[data-pdf-previous]").trigger("click");

        expect(view.get("[data-pdf-frame]").attributes("src")).toBe(
            "/files/u1/content#page=1&toolbar=0&navpanes=0&view=FitH",
        );
    });
});
