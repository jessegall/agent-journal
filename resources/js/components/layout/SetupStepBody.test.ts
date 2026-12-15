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

    it("takes its single way on at once when it has no button of its own", () => {
        const view = mount(SetupStepBody, { props: { layout } });

        expect(view.emitted("option")).toEqual([[command]]);
    });

    it("waits for a choice when it offers more than one way on", () => {
        const view = mount(SetupStepBody, { props: { layout: { ...layout, options: [picker, command] } } });

        expect(view.emitted("option")).toBeUndefined();
    });

    it("waits for its own button beside a single way on", () => {
        const primary = { label: "Continue", href: null };
        const view = mount(SetupStepBody, { props: { layout: { ...layout, primary } } });

        expect(view.emitted("option")).toBeUndefined();
    });
});
