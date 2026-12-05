// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";

const open = vi.hoisted(() => vi.fn());

vi.mock("@shared/sidePanels", () => ({ useSidePanels: () => ({ open }) }));
vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, router: { visit: vi.fn(), on: vi.fn() } }));

const page = {
    headline: "Good afternoon.",
    figures: [],
    date: "Saturday 5 December",
    weekLabel: "This week",
    needsLabel: "Needs you",
};
const panel = { recordType: "documents.report", recordKey: "12", label: "Update report" };

describe("Home", () => {
    it("opens a need that names a record in a side panel", async () => {
        const need = { label: "Update report ready", line: "Update report", actionLabel: "Read", href: "/x", tone: "note" as const, panel };
        const view = mount(Index, { props: { ...page, needs: [need] } });

        await view.get("[data-home-need] button").trigger("click");

        expect(open).toHaveBeenCalledWith("documents.report", "12", "Update report");
    });
});
