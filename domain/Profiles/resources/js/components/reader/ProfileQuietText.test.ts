// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const posts: { data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { post: (_url: string, data: unknown) => posts.push({ data }) } }));

const { TYPING_PAUSE } = await import("../../composables/profileSaves");
const { mountInProfile } = await import("../../testing/profileHost");
const { default: ProfileQuietText } = await import("./ProfileQuietText.vue");

function mountText() {
    return mountInProfile(ProfileQuietText, { name: "name", value: "Worker", label: "Name" }).view;
}

describe("a text of a profile written in place", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("saves a moment after the typing stops", async () => {
        const field = mountText().get("textarea");

        await field.setValue("Reviewer");
        expect(posts).toEqual([]);

        vi.advanceTimersByTime(TYPING_PAUSE);
        expect(posts).toEqual([{ data: { name: "Reviewer" } }]);
    });

    it("saves when it is left, and not again for the same words", async () => {
        const field = mountText().get("textarea");

        await field.setValue("Reviewer");
        await field.trigger("blur");
        vi.advanceTimersByTime(TYPING_PAUSE);

        expect(posts).toEqual([{ data: { name: "Reviewer" } }]);
    });

    it("saves no blank text", async () => {
        const field = mountText().get("textarea");

        await field.setValue("  ");
        await field.trigger("blur");

        expect(posts).toEqual([]);
    });
});
