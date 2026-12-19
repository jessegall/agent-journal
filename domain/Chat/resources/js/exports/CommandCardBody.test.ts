// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { CommandCardData } from "@generated/types/chat";
import CommandCardBody from "./CommandCardBody.vue";

const card = {
    label: "Command",
    title: "npm test",
    output: "ok",
    emptyText: "Nothing printed yet",
    stop: null,
} as CommandCardData;

describe("CommandCardBody", () => {
    it("takes the listener a card gives every body without a warning", () => {
        const warn = vi.spyOn(console, "warn").mockImplementation(() => undefined);

        const shown = mount(CommandCardBody, { props: { card }, attrs: { onChanged: () => undefined } });

        expect(shown.text()).toContain("ok");
        expect(warn).not.toHaveBeenCalled();
    });
});
