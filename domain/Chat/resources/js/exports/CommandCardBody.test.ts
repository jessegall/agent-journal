// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { CommandCardData } from "@generated/types/chat";
import CommandCardBody from "./CommandCardBody.vue";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

const card = {
    label: "Command",
    title: "npm test",
    command: "npm run test",
    output: "ok",
    emptyText: "Nothing printed yet",
    action: null,
} as CommandCardData;

describe("CommandCardBody", () => {
    it("shows the command and what it printed as a terminal, and says so while nothing was printed", () => {
        const shown = mount(CommandCardBody, { props: { card } });

        expect(shown.find("[data-terminal-screen] [data-command-line]").text()).toBe("$ npm run test");
        expect(shown.find("[data-terminal-screen] [data-command-output]").text()).toBe("ok");

        const quiet = mount(CommandCardBody, { props: { card: { ...card, output: null } } });

        expect(quiet.find("[data-command-output]").text()).toBe("Nothing printed yet");
    });

    it("takes the listener a card gives every body without a warning", () => {
        const warn = vi.spyOn(console, "warn").mockImplementation(() => undefined);

        const shown = mount(CommandCardBody, { props: { card }, attrs: { onChanged: () => undefined } });

        expect(shown.text()).toContain("ok");
        expect(warn).not.toHaveBeenCalled();
    });
});
