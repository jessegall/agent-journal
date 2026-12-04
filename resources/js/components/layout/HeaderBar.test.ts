// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import HeaderBar from "@components/layout/HeaderBar.vue";

const icon = '<template #icon="{ size }"><i :data-size="size" /></template>';

describe("HeaderBar", () => {
    it("shows its icon in a tile, its title, its line and what stands at its ends", () => {
        const view = mount(HeaderBar, {
            props: { title: "Terminal", subline: "Commands Agent 1 ran" },
            slots: { icon, start: "<button>Back</button>", end: "<button>Close</button>" },
        });
        const texts = view.findAll("button").map((button) => button.text());

        expect(view.get("[data-header-bar-icon] i").attributes("data-size")).toBe("lg");
        expect(view.text()).toContain("Terminal");
        expect(view.text()).toContain("Commands Agent 1 ran");
        expect(texts).toEqual(["Back", "Close"]);
    });

    it("puts what follows the title, such as a value, right after it", () => {
        const view = mount(HeaderBar, {
            props: { title: "Skill loaded" },
            slots: { icon, "title-end": "<span data-value>journal-shell</span>" },
        });

        expect(view.get("b").element.nextElementSibling?.hasAttribute("data-value")).toBe(true);
    });

    it("draws a smaller tile and icon in a card than in a panel", () => {
        const panel = mount(HeaderBar, { props: { title: "Terminal" }, slots: { icon } });
        const card = mount(HeaderBar, { props: { title: "Terminal", density: "card" }, slots: { icon } });

        expect(panel.get("[data-header-bar-icon]").classes()).toContain("size-8");
        expect(card.get("[data-header-bar-icon]").classes()).toContain("size-5.5");
        expect(card.get("[data-header-bar-icon] i").attributes("data-size")).toBe("sm");
        expect(card.find("[data-header-bar-subline]").exists()).toBe(false);
    });
});
