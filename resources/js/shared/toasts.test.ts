import { beforeEach, expect, it } from "vitest";
import { dismissToast, showToast, shownToasts } from "./toasts";

beforeEach(() => (shownToasts.value = []));

it("stacks the newest three toasts, oldest first, each with its tone", () => {
    showToast("First", "info");
    showToast("Second", "good");
    showToast("Third", "danger");
    showToast("Fourth", "good");

    expect(shownToasts.value.map((toast) => [toast.text, toast.tone])).toEqual([
        ["Second", "good"],
        ["Third", "danger"],
        ["Fourth", "good"],
    ]);
});

it("takes one toast off the screen and leaves the others", () => {
    showToast("Kept", "info");
    showToast("Closed", "info");

    dismissToast(shownToasts.value[1].id);

    expect(shownToasts.value.map((toast) => toast.text)).toEqual(["Kept"]);
});
