// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it } from "vitest";
import Sheet from "@components/dialog/Sheet.vue";

function sheet(isOpen = true) {
    const opener = document.createElement("button");
    document.body.append(opener);
    opener.focus();

    const view = mount(Sheet, {
        attachTo: document.body,
        props: { isOpen, title: "Notifications" },
        slots: { default: "<button id='first'>One</button><button id='last'>Two</button>" },
    });

    return { view, opener };
}

function press(target: Element, key: string, init: KeyboardEventInit = {}): KeyboardEvent {
    const event = new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true, ...init });

    target.dispatchEvent(event);

    return event;
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("Sheet", () => {
    it("is a modal dialog named by its heading, which takes the focus, and asks to close on Close", async () => {
        const { view } = sheet();
        await view.vm.$nextTick();
        await view.vm.$nextTick();

        const dialog = document.body.querySelector('[role="dialog"]') as HTMLElement;
        const heading = dialog.querySelector("h2") as HTMLElement;

        expect(dialog.getAttribute("aria-modal")).toBe("true");
        expect(dialog.getAttribute("aria-labelledby")).toBe(heading.id);
        expect(heading.textContent?.trim()).toBe("Notifications");
        expect(document.activeElement).toBe(heading);

        (document.body.querySelector('button[aria-label="Close"]') as HTMLElement).click();

        expect(view.emitted("close")).toHaveLength(1);
    });

    it("keeps Tab inside, closes once on Escape and gives the focus back", async () => {
        const { view, opener } = sheet();
        await view.vm.$nextTick();
        await view.vm.$nextTick();

        const last = document.body.querySelector("#last") as HTMLElement;
        const first = document.body.querySelector('button[aria-label="Close"]') as HTMLElement;

        last.focus();
        const tab = press(last, "Tab");

        expect(tab.defaultPrevented).toBe(true);
        expect(document.activeElement).toBe(first);

        press(last, "Escape");

        expect(view.emitted("close")).toHaveLength(1);

        await view.setProps({ isOpen: false });

        expect(document.body.querySelector('[role="dialog"]')).toBeNull();
        expect(document.activeElement).toBe(opener);
    });
});
