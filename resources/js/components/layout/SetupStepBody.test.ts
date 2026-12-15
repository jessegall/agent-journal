// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import SetupStepBody from "./SetupStepBody.vue";
import type { SetupOptionData, SetupStepLayoutData } from "@generated/types/core";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { visit }, Link: { template: "<a><slot /></a>" } }));

const command: SetupOptionData = {
    choice: "command",
    icon: "term",
    title: "Run one command",
    line: "In your project's folder",
    href: null,
};
const picker: SetupOptionData = {
    choice: "picker",
    icon: "folder",
    title: "Choose a folder",
    line: "On this machine",
    href: null,
};
const layout: SetupStepLayoutData = {
    title: "Choose a folder",
    line: "Select the folder your project is in.",
    back: { label: "Back", href: "/setup/connect" },
    options: [command],
    isCentred: false,
    isWide: false,
    isFinished: false,
};

describe("a setup step", () => {
    beforeEach(() => visit.mockClear());

    it("hands a card without an address to its page when chosen", async () => {
        const view = mount(SetupStepBody, { props: { layout: { ...layout, options: [picker, command] } } });

        expect(view.emitted("option")).toBeUndefined();

        await view.find('[data-setup-option="command"]').trigger("click");

        expect(view.emitted("option")).toEqual([[command]]);
    });
});
