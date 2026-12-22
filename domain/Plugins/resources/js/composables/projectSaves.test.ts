// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { SaveTarget } from "./projectSaves";

type Visit = {
    onSuccess: (page: { flash: unknown }) => void;
    onError: (errors: Record<string, string>) => void;
    onFinish: () => void;
};

const posts: { url: string; data: unknown; visit: Visit }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ flash: {} }),
    useForm: () => ({
        transform: (sent: () => unknown) => ({
            post: (url: string, visit: Visit) => posts.push({ url, data: sent(), visit }),
        }),
    }),
}));

const { ProjectSavesMissing, SAVED_SHOWN_FOR, mergedChange, provideProjectSaves, useProjectSave } = await import(
    "./projectSaves"
);
const { mount } = await import("@vue/test-utils");

const target: SaveTarget = { href: "/settings", seenRevision: 1 };

function hostedSaves() {
    let saves!: ReturnType<typeof provideProjectSaves>;

    mount(
        defineComponent({
            setup() {
                saves = provideProjectSaves(() => target);

                return () => h("div");
            },
        }),
    );

    return saves;
}

function succeed(position: number, flash: unknown = {}): void {
    posts[position]!.visit.onSuccess({ flash });
    posts[position]!.visit.onFinish();
}

describe("the saves of a project's plugin", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
        target.href = "/settings";
        target.seenRevision = 1;
    });

    afterEach(() => vi.useRealTimers());

    it("sends a change with the revision it was made on and shows it saved for a moment", () => {
        const saves = hostedSaves();

        saves.save({ checkRuns: "manual" });

        expect(posts[0]).toMatchObject({ url: "/settings", data: { checkRuns: "manual", seenRevision: 1 } });
        expect(saves.status.value).toBe("saving");

        succeed(0);
        expect(saves.status.value).toBe("saved");

        vi.advanceTimersByTime(SAVED_SHOWN_FOR);
        expect(saves.status.value).toBe("idle");
    });

    it("sends what changed during a save together after it, on the revision that save left", () => {
        const saves = hostedSaves();

        saves.save({ settings: { strict: true } });
        saves.save({ settings: { limit: 80 } });
        saves.save({ paths: ["app/**"], settings: { limit: 100 } });
        expect(posts).toHaveLength(1);

        target.seenRevision = 2;
        succeed(0);

        expect(posts).toHaveLength(2);
        expect(posts[1]!.data).toEqual({ paths: ["app/**"], settings: { limit: 100 }, seenRevision: 2 });
    });

    it("shows why a change was refused instead of Saved", () => {
        const saves = hostedSaves();
        const refusal = { title: "Setting refused", detail: null, isWarning: true };

        saves.save({ settings: { limit: 0 } });
        succeed(0, { pluginRefusal: refusal });

        expect(saves.status.value).toBe("idle");
        expect(saves.refusal.value).toEqual(refusal);
    });

    it("sends nothing where nothing can be saved", () => {
        target.href = null;

        hostedSaves().save({ checkRuns: "manual" });

        expect(posts).toHaveLength(0);
    });

    it("lets the later of two changes win", () => {
        expect(mergedChange({ settings: { a: 1, b: 2 } }, { settings: { b: 3 } })).toEqual({
            settings: { a: 1, b: 3 },
        });
        expect(mergedChange({ paths: ["app/**"] }, { paths: [] })).toEqual({ paths: [] });
    });

    it("is refused outside the page", () => {
        const part = defineComponent({
            setup() {
                useProjectSave();

                return () => h("div");
            },
        });

        expect(() => mount(part)).toThrow(ProjectSavesMissing);
    });
});
