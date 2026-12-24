// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

const posts: string[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { post: (url: string) => posts.push(url) } }));

const { UNDO_TIME, useProfileDeletion } = await import("./profileDeletion");

function mountDeletion() {
    let deletion!: ReturnType<typeof useProfileDeletion>;
    const view = mount(
        defineComponent({
            setup() {
                deletion = useProfileDeletion(() => "/actions/DeleteProfileCommand/01profile");

                return () => h("div");
            },
        }),
    );

    return { view, deletion };
}

describe("deleting a profile", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("sends the delete once Undo had its time", () => {
        const { deletion } = mountDeletion();

        deletion.start();
        expect(deletion.isPending.value).toBe(true);
        expect(posts).toEqual([]);

        vi.advanceTimersByTime(UNDO_TIME);
        expect(posts).toEqual(["/actions/DeleteProfileCommand/01profile"]);
    });

    it("keeps the profile on Undo", () => {
        const { deletion } = mountDeletion();

        deletion.start();
        deletion.undo();
        vi.advanceTimersByTime(UNDO_TIME);

        expect(deletion.isPending.value).toBe(false);
        expect(posts).toEqual([]);
    });

    it("sends the delete at once when the page is left before", () => {
        const { view, deletion } = mountDeletion();

        deletion.start();
        view.unmount();

        expect(posts).toHaveLength(1);
    });

    it("sends the delete once when the tab is closed before", () => {
        const beacon = vi.fn(() => true);

        vi.stubGlobal("navigator", { sendBeacon: beacon });

        const { view, deletion } = mountDeletion();

        window.dispatchEvent(new Event("pagehide"));
        expect(beacon).not.toHaveBeenCalled();

        deletion.start();
        window.dispatchEvent(new Event("pagehide"));
        view.unmount();

        expect(beacon).toHaveBeenCalledExactlyOnceWith("/actions/DeleteProfileCommand/01profile");
        expect(posts).toEqual([]);
        vi.unstubAllGlobals();
    });
});
