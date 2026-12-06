// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
}));

const { default: DockedCard } = await import("./DockedCard.vue");

describe("DockedCard", () => {
    it("heads its content with its icon, title and state, and opens and undocks from the header", async () => {
        const view = mount(DockedCard, {
            props: { title: "Build", icon: "term" },
            slots: { state: "<span data-state>Running</span>", default: "<pre>done</pre>" },
        });

        expect(view.get("[data-header-bar]").text()).toContain("Build");
        expect(view.get("[data-header-bar-icon] [data-state]").text()).toBe("Running");
        expect(view.get("[data-docked-card-content]").text()).toBe("done");

        await view.get('[aria-label="Open Build"]').trigger("click");
        await view.get('[aria-label="Undock Build"]').trigger("click");
        await view.get("[data-docked-card]").trigger("keydown", { key: "Enter" });

        expect(view.emitted("open")).toHaveLength(2);
        expect(view.emitted("undock")).toHaveLength(1);
    });

    it("folds to its header bar and unfolds again, keeping the details beside its state", async () => {
        const view = mount(DockedCard, {
            props: { title: "Build", icon: "term" },
            slots: { details: "<span data-details>3s</span>", default: "<pre>done</pre>" },
        });

        await view.get('[aria-label="Fold Build"]').trigger("click");

        expect(view.find("[data-docked-card-content]").exists()).toBe(false);
        expect(view.get("[data-header-bar] [data-details]").text()).toBe("3s");

        await view.get('[aria-label="Unfold Build"]').trigger("click");

        expect(view.get("[data-docked-card-content]").text()).toBe("done");
    });

    it("is its header alone when it has no content, and offers no Open when it cannot open", () => {
        const view = mount(DockedCard, { props: { title: "Ask for review", icon: "activity", canOpen: false } });

        expect(view.find("[data-docked-card-content]").exists()).toBe(false);
        expect(view.find('[aria-label="Open Ask for review"]').exists()).toBe(false);
        expect(view.find("[data-docked-card-fold]").exists()).toBe(false);
    });
    it("pops out from the dock and docks back from a window, whose header is then its handle", async () => {
        const docked = mount(DockedCard, { props: { title: "Build", icon: "term" } });

        await docked.get('[aria-label="Pop out Build"]').trigger("click");

        expect(docked.emitted("popOut")).toHaveLength(1);
        expect(docked.find('[aria-label="Dock Build back"]').exists()).toBe(false);
        expect(docked.get("[data-header-bar]").attributes("data-window-handle")).toBeUndefined();

        const floating = mount(DockedCard, { props: { title: "Build", icon: "term", isFloating: true } });

        await floating.get('[aria-label="Dock Build back"]').trigger("click");

        expect(floating.emitted("dockBack")).toHaveLength(1);
        expect(floating.find('[aria-label="Pop out Build"]').exists()).toBe(false);
        expect(floating.get("[data-header-bar]").attributes("data-window-handle")).toBe("");
    });
});
