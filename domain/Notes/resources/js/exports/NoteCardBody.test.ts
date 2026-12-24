// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { NoteCardData } from "@generated/types/notes";
import NoteCardBody from "./NoteCardBody.vue";

describe("NoteCardBody", () => {
    it("shows the start of the note", () => {
        const body = mount(NoteCardBody, { props: { card: { start: "203.0.113.7" } as NoteCardData } });

        expect(body.get("[data-note-card-start]").text()).toBe("203.0.113.7");
    });
});
