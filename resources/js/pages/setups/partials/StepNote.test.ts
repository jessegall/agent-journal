// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import StepNote from "./StepNote.vue";

it("shows its text as a note with its action at the right end", () => {
    const text = "Turn the bridge on.";
    const note = mount(StepNote, { slots: { default: text, action: '<button type="button">Try again</button>' } });

    expect(note.get('[role="note"]').text()).toContain(text);
    expect(note.get("button").element.parentElement?.previousElementSibling?.textContent).toBe(text);
});

it("draws a danger note in the danger tone", () => {
    const note = mount(StepNote, { props: { tone: "danger" }, slots: { default: "Failed." } });

    expect(note.get('[role="note"]').classes()).toContain("text-danger");
});
