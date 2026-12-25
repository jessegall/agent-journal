// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import { h } from "vue";
import HighlightedText from "./HighlightedText.vue";

function mounted(text: string, words: string) {
    return mount({ render: () => h("p", [h(HighlightedText, { text, words })]) });
}

it("marks every place that holds the words, case ignored", () => {
    const text = mounted("Steps before steps", "STEPS");

    expect(text.findAll("[data-highlight]").map((hit) => hit.text())).toEqual(["Steps", "steps"]);
    expect(text.text()).toBe("Steps before steps");
});

it("shows the text alone while no words are given", () => {
    const text = mounted("Offline after", "  ");

    expect(text.find("[data-highlight]").exists()).toBe(false);
    expect(text.text()).toBe("Offline after");
});

it("marks each of the words only where a word starts with it", () => {
    const text = mount({
        render: () =>
            h("p", [
                h(HighlightedText, { text: "Apart, a part. Parts (new)", words: "part new", match: "word-start" }),
            ]),
    });

    expect(text.findAll("[data-highlight]").map((hit) => hit.text())).toEqual(["part", "Part", "new"]);
});
