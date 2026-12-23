// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import FoldedText from "./FoldedText.vue";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

it("shows a short text whole, without a button", () => {
    const view = mount(FoldedText, { props: { text: "Count the routes." } });

    expect(view.text()).toBe("Count the routes.");
    expect(view.find("[data-folded-text-toggle]").exists()).toBe(false);
});

it("opens the rest of a long text and folds it again", async () => {
    const view = mount(FoldedText, { props: { text: "one\ntwo\nthree\nfour\nfive" } });
    const toggle = view.get("[data-folded-text-toggle]");

    expect(view.get("[data-folded-text]").classes()).toContain("line-clamp-4");
    expect(toggle.attributes("aria-expanded")).toBe("false");

    await toggle.trigger("click");

    expect(view.get("[data-folded-text]").classes()).not.toContain("line-clamp-4");
    expect(toggle.text()).toBe("Show less");

    await toggle.trigger("click");

    expect(view.get("[data-folded-text]").classes()).toContain("line-clamp-4");
});
