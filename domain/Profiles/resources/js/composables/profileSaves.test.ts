// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Visit = {
    onSuccess: () => void;
    onError: (errors: Record<string, string>) => void;
    onFinish: () => void;
    only: string[];
};

const posts: { url: string; data: unknown; visit: Visit }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (url: string, data: unknown, visit: Visit) => posts.push({ url, data, visit }) },
}));

const { SAVED_SHOWN_FOR } = await import("@shared/savedChange");
const { ProfileSavesMissing, useProfileSave } = await import("./profileSaves");
const { UPDATE_HREF, mountInProfile } = await import("../testing/profileHost");
const { mount } = await import("@vue/test-utils");

function hostedSave() {
    let saver!: ReturnType<typeof useProfileSave>;
    const part = defineComponent({
        setup() {
            saver = useProfileSave("name");

            return () => h("div");
        },
    });
    const { latest } = mountInProfile(part);

    return { saver, latest };
}

describe("a save of a profile's page", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("posts the change, shows it saving and saved, and so does the page, then goes quiet", () => {
        const { saver, latest } = hostedSave();

        saver.save({ name: "Reviewer" });

        expect(posts[0]).toMatchObject({ url: UPDATE_HREF, data: { name: "Reviewer" } });
        expect(posts[0]!.visit.only).toEqual(["profile", "reader"]);
        expect(saver.status.value).toBe("saving");
        expect(latest.value).toBe("saving");

        posts[0]!.visit.onSuccess();
        posts[0]!.visit.onFinish();
        expect(saver.status.value).toBe("saved");
        expect(latest.value).toBe("saved");

        vi.advanceTimersByTime(SAVED_SHOWN_FOR);
        expect(saver.status.value).toBe("idle");
    });

    it("does what comes after it once the change is saved", () => {
        const { saver } = hostedSave();
        const done = vi.fn();

        saver.save({ name: "Reviewer" }, done);
        expect(done).not.toHaveBeenCalled();

        posts[0]!.visit.onSuccess();
        expect(done).toHaveBeenCalledOnce();
    });

    it("gives the first refusal back as its error, and does nothing after it", () => {
        const { saver } = hostedSave();
        const done = vi.fn();

        saver.save({ name: "" }, done);
        posts[0]!.visit.onError({ name: "The name field is required." });
        posts[0]!.visit.onFinish();
        expect(done).not.toHaveBeenCalled();

        expect(saver.status.value).toBe("idle");
        expect(saver.error.value).toBe("The name field is required.");
    });

    it("is refused outside a profile's page", () => {
        const part = defineComponent({
            setup() {
                useProfileSave("name");

                return () => h("div");
            },
        });

        expect(() => mount(part)).toThrow(ProfileSavesMissing);
    });
});
