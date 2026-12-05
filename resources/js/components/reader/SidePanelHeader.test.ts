// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { SidePanelPosition } from "@components/shell/sidePanelContext";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
}));

const { default: SidePanelHeader } = await import("@components/reader/SidePanelHeader.vue");
const { provideSidePanel } = await import("@components/shell/sidePanelContext");

function headerIn(place: SidePanelPosition) {
    const host = defineComponent({
        setup() {
            provideSidePanel(place);

            return () => h(SidePanelHeader, { icon: "term", title: "Terminal", subline: "Commands Agent 1 ran" });
        },
    });

    return mount(host, { attachTo: document.body });
}

function placeBesideTheChat(): SidePanelPosition {
    return {
        backLabel: null,
        back: vi.fn(),
        close: vi.fn(),
        move: { label: "Open in the side panel", icon: "pop-out", run: vi.fn() },
    };
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("SidePanelHeader", () => {
    it("shows the title and its line, and moves the panel with an icon button named by the move's label", async () => {
        const place = placeBesideTheChat();
        const view = headerIn(place);
        const move = view.get("[data-panel-move]");

        expect(view.text()).toContain("Terminal");
        expect(view.text()).toContain("Commands Agent 1 ran");
        expect(move.attributes("aria-label")).toBe("Open in the side panel");
        expect(move.text()).toBe("");

        await move.trigger("click");

        expect(place.move?.run).toHaveBeenCalledOnce();
    });

    it("closes through its place and shows Back only when a panel lies under it", async () => {
        const place = { ...placeBesideTheChat(), backLabel: "Tasks" };
        const view = headerIn(place);

        await view.get('[aria-label="Back to Tasks"]').trigger("click");
        await view.get('[aria-label="Close Terminal"]').trigger("click");

        expect(place.back).toHaveBeenCalledOnce();
        expect(place.close).toHaveBeenCalledOnce();
        expect(headerIn(placeBesideTheChat()).find('[aria-label^="Back to"]').exists()).toBe(false);
    });
});
