// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it } from "vitest";
import SlidingBar from "./SlidingBar.vue";

function draw(isShown: boolean) {
    return mount(SlidingBar, {
        props: { isShown },
        slots: { default: "Updated" },
        global: { stubs: { transition: false } },
        attachTo: document.body,
    });
}

afterEach(() => document.body.replaceChildren());

it("stands there at once when the page is drawn with it, and slides open when it comes later", async () => {
    const early = draw(true);

    expect(early.get("[data-sliding-bar]").classes()).not.toContain("opacity-0");

    const later = draw(false);

    expect(later.find("[data-sliding-bar]").exists()).toBe(false);

    await later.setProps({ isShown: true });

    expect(later.get("[data-sliding-bar]").classes()).toContain("opacity-0");
});

it("keeps its words while it slides closed", async () => {
    const bar = draw(true);

    await bar.setProps({ isShown: false });

    expect(document.querySelector("[data-sliding-bar]")?.textContent).toBe("Updated");
});
