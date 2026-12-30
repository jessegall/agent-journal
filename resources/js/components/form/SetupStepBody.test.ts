// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import SetupStepBody from "./SetupStepBody.vue";
import type { SetupOptionData, SetupStepLayoutData } from "@generated/types/core";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {} }),
    router: { visit },
    Link: { template: "<a><slot /></a>" },
}));

const command: SetupOptionData = {
    choice: "command",
    icon: "term",
    title: "Run one command",
    line: "In your project's folder",
    href: null,
    dialog: null,
};
const picker: SetupOptionData = {
    choice: "picker",
    icon: "folder",
    title: "Choose a folder",
    line: "On this machine",
    href: null,
    dialog: null,
};
const layout: SetupStepLayoutData = {
    title: "Choose a folder",
    line: "Select a project folder",
    back: { label: "Back", href: "/setup/connect", dialog: null },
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

    it("takes the only way on by itself when the page acts on it", () => {
        const view = mount(SetupStepBody, { props: { layout } });

        expect(view.emitted("option")).toEqual([[command]]);
    });

    it("waits for a choice when the step has a button of its own beside its one card", () => {
        const withButton = { ...layout, primary: { label: "Next", href: "/setup/next", dialog: null } };
        const view = mount(SetupStepBody, { props: { layout: withButton } });

        expect(view.emitted("option")).toBeUndefined();
    });

    it("puts the cursor in its first field when it opens", () => {
        const fields = '<input type="hidden" name="token" /><input name="email" /><input name="password" />';
        const view = mount(SetupStepBody, {
            props: { layout: { ...layout, options: [] }, isForm: true },
            slots: { default: fields },
            attachTo: document.body,
        });

        expect(document.activeElement?.getAttribute("name")).toBe("email");

        view.unmount();
    });
});
