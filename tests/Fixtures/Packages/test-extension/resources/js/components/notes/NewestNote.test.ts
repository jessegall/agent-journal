// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import NewestNote from "./NewestNote.vue";

it("shows only the newest note", () => {
    const note = mount(NewestNote, {
        props: { notes: ["Winter coats", "Summer hats"] },
    });

    expect(note.text()).toBe("Winter coats");
});
