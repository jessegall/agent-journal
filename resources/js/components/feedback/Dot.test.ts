// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Dot from "@components/feedback/Dot.vue";

describe("Dot", () => {
    it.each([
        ["idle", "Idle", "bg-status-idle"],
        ["working", "Working", "bg-status-working"],
        ["waiting", "Waiting on you", "bg-status-waiting"],
        ["failed", "Failed", "bg-status-failed"],
    ] as const)("draws the %s state as an 8 px dot in its colour that names its word", (state, word, colour) => {
        const dot = mount(Dot, { props: { state } });

        expect([dot.attributes("role"), dot.attributes("aria-label"), dot.attributes("title")]).toEqual([
            "img",
            word,
            word,
        ]);
        expect(dot.classes()).toEqual(expect.arrayContaining(["size-2", colour]));
    });

    it("stays a hidden 6 px mark beside a word when it shows no state", () => {
        const dot = mount(Dot, { props: { tone: "brand" } });

        expect([dot.attributes("aria-hidden"), dot.attributes("role")]).toEqual(["true", undefined]);
        expect(dot.classes()).toEqual(expect.arrayContaining(["size-1.5", "bg-brand"]));
    });
});
