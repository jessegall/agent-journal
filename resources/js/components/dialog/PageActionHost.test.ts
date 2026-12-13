// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { PageActionData } from "@/generated/types/core";

const visit = vi.fn();
let leavePage: () => void = () => undefined;

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        visit: (...visited: unknown[]) => visit(...visited),
        on: (_event: string, listener: () => void) => {
            leavePage = listener;

            return () => undefined;
        },
    },
}));

const { default: PageActionHost } = await import("./PageActionHost.vue");
const { default: PageActionButton } = await import("@components/button/PageActionButton.vue");

const action: PageActionData = {
    label: "Delete",
    icon: null,
    href: "/rules/1",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    key: null,
};

function draw(given: Partial<PageActionData>) {
    return mount(
        {
            components: { PageActionHost, PageActionButton },
            props: ["action"],
            emits: ["dialog"],
            template:
                '<PageActionHost @dialog="$emit(\'dialog\', $event)"><PageActionButton :action="action" /></PageActionHost>',
        },
        { attachTo: document.body, props: { action: { ...action, ...given } } },
    );
}

const pressed = (selector: string) => {
    document.querySelector<HTMLElement>(selector)?.click();

    return flushPromises();
};

describe("PageActionHost", () => {
    beforeEach(() => visit.mockClear());
    afterEach(() => {
        document.body.innerHTML = "";
    });

    it("draws an action that only goes to its address as a link", () => {
        expect(draw({ method: "get" }).get("a").attributes("href")).toBe("/rules/1");
    });

    it("posts an action at once and keeps the page as it is", async () => {
        await draw({ only: ["results"] })
            .get("button")
            .trigger("click");

        expect(visit).toHaveBeenCalledWith("/rules/1", {
            method: "post",
            only: ["results"],
            preserveScroll: true,
            preserveState: true,
        });
    });

    it("hands an action that names a dialog on", async () => {
        const view = draw({ href: null, dialog: "rules.create" });
        await view.get("button").trigger("click");

        expect(view.emitted("dialog")).toHaveLength(1);
        expect(visit).not.toHaveBeenCalled();
    });

    it("asks the question of an action first and sends it once", async () => {
        await draw({ confirm: "Delete this rule?" }).get("button").trigger("click");
        expect(visit).not.toHaveBeenCalled();
        expect(document.querySelector('[role="alertdialog"]')?.textContent).toContain("Delete this rule?");

        await pressed("[data-action-confirm]");

        expect(visit).toHaveBeenCalledTimes(1);
        expect(document.querySelector('[role="alertdialog"]')).toBeNull();
    });

    it.each([
        ["Cancel", () => pressed("[data-action-cancel]")],
        ["another page", async () => (leavePage(), await flushPromises())],
    ])("sends nothing after %s", async (_name, leave) => {
        await draw({ confirm: "Delete this rule?" }).get("button").trigger("click");
        await leave();

        expect(visit).not.toHaveBeenCalled();
        expect(document.querySelector('[role="alertdialog"]')).toBeNull();
    });
});
