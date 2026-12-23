// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it } from "vitest";
import AlertDialog from "./AlertDialog.vue";

afterEach(() => {
    document.body.innerHTML = "";
});

function alert(props: Record<string, unknown> = {}) {
    return mount(AlertDialog, {
        attachTo: document.body,
        props: { open: true, title: "Reset the journal?", description: "The journal starts fresh", ...props },
        slots: { footer: "<button data-cancel>Cancel</button><button data-reset>Reset</button>" },
        global: { stubs: { teleport: true } },
    });
}

it("is an alert dialog named by its title and described by its warning, and closes once on Escape", async () => {
    const view = alert({ initialFocus: "[data-cancel]" });
    const dialog = view.get('[role="alertdialog"]');

    expect(dialog.attributes("aria-modal")).toBe("true");
    expect(dialog.get(`[id="${dialog.attributes("aria-labelledby")}"]`).text()).toBe("Reset the journal?");
    expect(dialog.get(`[id="${dialog.attributes("aria-describedby")}"]`).text()).toBe("The journal starts fresh");
    await dialog.trigger("keydown", { key: "Escape" });
    expect(view.emitted("close")).toHaveLength(1);
});

it("has no description reference without a description, and starts on the chosen control", async () => {
    const view = alert({ description: undefined, initialFocus: "[data-cancel]" });
    await view.vm.$nextTick();
    await view.vm.$nextTick();

    expect(view.get('[role="alertdialog"]').attributes("aria-describedby")).toBeUndefined();
    expect(document.activeElement).toBe(view.get("[data-cancel]").element);
});

it("keeps Tab inside and gives the focus back to what opened it", async () => {
    const opener = document.createElement("button");
    document.body.append(opener);
    opener.focus();

    const view = alert({ initialFocus: "[data-cancel]" });
    await view.vm.$nextTick();
    await view.vm.$nextTick();

    const reset = view.get("[data-reset]").element as HTMLElement;

    reset.focus();
    const tab = new KeyboardEvent("keydown", { key: "Tab", bubbles: true, cancelable: true });
    reset.dispatchEvent(tab);

    expect(tab.defaultPrevented).toBe(true);
    expect(document.activeElement).toBe(view.get("header button").element);

    await view.setProps({ open: false });

    expect(document.activeElement).toBe(opener);
});
