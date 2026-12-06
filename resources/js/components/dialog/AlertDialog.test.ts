// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import AlertDialog from "./AlertDialog.vue";

it("associates the warning and title with the dialog and closes on Escape", async () => {
    const title = "Reset the journal?";
    const description = "The journal starts fresh";
    const view = mount(AlertDialog, {
        props: { open: true, title, description, initialFocus: "[data-cancel]" },
        slots: { footer: "<button data-cancel>Cancel</button>" },
        global: { stubs: { teleport: true } },
    });
    const dialog = view.get('[role="alertdialog"]');

    expect(dialog.get(`[id="${dialog.attributes("aria-labelledby")}"]`).text()).toBe(title);
    expect(dialog.get(`[id="${dialog.attributes("aria-describedby")}"]`).text()).toBe(description);
    await dialog.trigger("keydown", { key: "Escape" });
    expect(view.emitted("close")).toHaveLength(1);
});
