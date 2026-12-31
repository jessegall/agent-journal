// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import FadedMemoriesMark from "./FadedMemoriesMark.vue";

const memory = { number: 4, text: "Tests run in Docker", line: "Weight 3, was 4", href: "/memories/4" };

it("lists each memory with its number, text and weight, under what became of it", () => {
    const shown = mount(FadedMemoriesMark, { props: { content: { removed: [], faded: [memory] } } });

    expect(shown.findAll("[data-list-group]").map((group) => group.text())).toEqual(["Importance lowered1"]);
    expect(shown.get("[data-faded-memory]").text()).toContain("#4");
    expect(shown.get("[data-faded-memory]").text()).toContain("Weight 3, was 4");
    expect(shown.get("[data-faded-memory]").attributes("href")).toBe("/memories/4");
});
