// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import InProgressVeil from "./InProgressVeil.vue";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" } }));

function mounted(line: string | null) {
    return mount(InProgressVeil, { props: { line }, slots: { default: "<button>Buy</button>" } });
}

const LINE = "Arthur is working on this screen";

describe("InProgressVeil", () => {
    it("leaves a finished screen as it is", () => {
        const veil = mounted(null);

        expect(veil.find("[data-in-progress]").exists()).toBe(false);
        expect(veil.get("[data-in-progress-content]").attributes("inert")).toBeUndefined();
    });

    it("puts a screen that is worked on out of reach and says who works on it", () => {
        const veil = mounted(LINE);

        expect(veil.get("[data-in-progress]").text()).toContain(LINE);
        expect(veil.get("[data-in-progress-content]").attributes("inert")).toBeDefined();
    });

    it("shows it anyway on a press, and takes the blur away by itself once the work ends", async () => {
        const veil = mounted(LINE);

        await veil.get("[data-in-progress] button").trigger("click");

        expect(veil.find("[data-in-progress]").exists()).toBe(false);

        await veil.setProps({ line: null });
        await veil.setProps({ line: LINE });

        expect(veil.find("[data-in-progress]").exists()).toBe(true);
    });
});
