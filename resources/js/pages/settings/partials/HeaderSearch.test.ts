// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it } from "vitest";
import HeaderSearch from "./HeaderSearch.vue";

function mounted(words = "") {
    return mount(HeaderSearch, {
        props: { labels: { search: "Search all settings", clear: "Clear search" }, modelValue: words },
        attachTo: document.body,
    });
}

afterEach(() => {
    document.body.innerHTML = "";
});

it("focuses the search when / is pressed outside a field", () => {
    const search = mounted();

    document.body.dispatchEvent(new KeyboardEvent("keydown", { key: "/", bubbles: true }));

    expect(document.activeElement).toBe(search.get("input").element);
});

it("clears the words on Escape", async () => {
    const search = mounted("steps");

    await search.get("input").trigger("keydown", { key: "Escape" });

    expect(search.emitted("update:modelValue")).toEqual([[""]]);
});

it("clears the words by its button", async () => {
    const search = mounted("steps");

    await search.get("[data-settings-search-clear]").trigger("click");

    expect(search.emitted("update:modelValue")).toEqual([[""]]);
});
