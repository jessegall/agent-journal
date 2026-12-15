// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (...options: unknown[]) => reload(...options) },
}));

const { default: CheckoutChangesDialog } = await import("./CheckoutChangesDialog.vue");

const checkoutId = "01JAAAAAAAAAAAAAAAAAAAAAAA";

describe("CheckoutChangesDialog", () => {
    it("reads the changes of its checkout alone when it opens and lists their files", async () => {
        const view = mount(CheckoutChangesDialog, { attachTo: document.body, props: { checkoutId } });
        const read = reload.mock.calls[0]?.[0];

        expect(read).toMatchObject({ only: ["changes"], data: { record: checkoutId } });

        await view.setProps({ changes: { checkoutId, files: ["src/A.php", "README.md"] } });
        read.onSuccess();
        await nextTick();

        const files = [...document.body.querySelectorAll("[data-changed-files] li")].map((line) => line.textContent);

        expect(files).toEqual(["src/A.php", "README.md"]);
        view.unmount();
    });
});
