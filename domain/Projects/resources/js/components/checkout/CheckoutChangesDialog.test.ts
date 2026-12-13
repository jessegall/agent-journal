// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (...options: unknown[]) => reload(...options) },
}));

const { default: CheckoutChangesDialog } = await import("./CheckoutChangesDialog.vue");

const texts = {
    checkoutId: "01JAAAAAAAAAAAAAAAAAAAAAAA",
};

describe("CheckoutChangesDialog", () => {
    it("reads the changes when it opens and lists the files of its own checkout", async () => {
        const view = mount(CheckoutChangesDialog, { attachTo: document.body, props: texts });

        expect(reload).toHaveBeenCalledWith({ only: ["changes"], preserveErrors: true });
        expect(document.body.querySelector("[data-changed-files]")).toBeNull();

        await view.setProps({
            changes: {
                checkouts: [
                    { checkoutId: texts.checkoutId, files: ["src/A.php", "README.md"] },
                    { checkoutId: "01JBBBBBBBBBBBBBBBBBBBBBBB", files: ["other.txt"] },
                ],
            },
        });

        const files = [...document.body.querySelectorAll("[data-changed-files] li")].map((line) => line.textContent);

        expect(files).toEqual(["src/A.php", "README.md"]);
        view.unmount();
    });
});
