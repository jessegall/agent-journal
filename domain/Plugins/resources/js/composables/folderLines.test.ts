// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import type { PluginFolderData } from "@generated/types/plugins";
import type { FolderLines } from "./folderLines";

type Visit = {
    onSuccess: (page: { flash: unknown }) => void;
    onError: (errors: Record<string, string>) => void;
    onFinish: () => void;
};

const posts: { data: Record<string, unknown>; visit: Visit }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ flash: {} }),
    router: {
        post: (_url: string, data: Record<string, unknown>, visit: Visit) => posts.push({ data, visit }),
    },
}));

const { useFolderLines } = await import("./folderLines");
const { provideProjectSaves } = await import("./projectSaves");
const { mount } = await import("@vue/test-utils");

const app: PluginFolderData = { pattern: "app", count: 90, isGone: false };
const domain: PluginFolderData = { pattern: "domain", count: 60, isGone: false };
const tests: PluginFolderData = { pattern: "tests", count: 30, isGone: false };

const folders = ref<PluginFolderData[]>([]);

function shownList() {
    let list!: FolderLines;
    let saves!: ReturnType<typeof provideProjectSaves>;

    const part = defineComponent({
        setup() {
            list = useFolderLines("checked", () => folders.value);

            return () => h("div");
        },
    });

    mount(
        defineComponent({
            setup() {
                saves = provideProjectSaves(() => ({ href: "/settings", seenRevision: 1 }));

                return () => h(part);
            },
        }),
    );

    return { list, saves };
}

function succeed(position: number, shown: PluginFolderData[]): void {
    folders.value = shown;
    posts[position]!.visit.onSuccess({ flash: {} });
    posts[position]!.visit.onFinish();
}

function refuse(position: number, reason: string): void {
    posts[position]!.visit.onError({ folder: reason });
    posts[position]!.visit.onFinish();
}

function shownOf(list: FolderLines): string[] {
    return list.lines.value.map(({ folder, isRemoved }) => (isRemoved ? `(${folder.pattern})` : folder.pattern));
}

describe("a list of folders", () => {
    beforeEach(() => {
        posts.length = 0;
        folders.value = [app, domain, tests];
    });

    it("saves the whole list without a removed folder, which keeps its place", () => {
        const { list } = shownList();

        list.remove(domain);

        expect(posts[0]!.data.checked).toEqual(["app", "tests"]);
        expect(shownOf(list)).toEqual(["app", "(domain)", "tests"]);

        succeed(0, [app, tests]);

        expect(shownOf(list)).toEqual(["app", "(domain)", "tests"]);
    });

    it("puts a removed folder back", () => {
        const { list } = shownList();

        list.remove(domain);
        succeed(0, [app, tests]);
        list.undo(domain);

        expect(posts[1]!.data.checked).toEqual(["app", "tests", "domain"]);

        succeed(1, [app, domain, tests]);

        expect(shownOf(list)).toEqual(["app", "domain", "tests"]);
    });

    it("builds a second change on what the first one left", () => {
        const { list } = shownList();

        list.remove(app);
        list.remove(tests);
        succeed(0, [domain, tests]);

        expect(posts[1]!.data.checked).toEqual(["domain"]);
        expect(shownOf(list)).toEqual(["(app)", "domain", "(tests)"]);
    });

    it("puts a new folder last and marks it, and moves no other when the counts change", () => {
        const { list } = shownList();
        const take = vi.fn();

        list.add("lang", { take });
        succeed(0, [
            { pattern: "lang", count: 95, isGone: false },
            { ...tests, count: 80 },
            { ...app, count: 70 },
            domain,
        ]);

        expect(take).toHaveBeenCalledOnce();
        expect(shownOf(list)).toEqual(["app", "domain", "tests", "lang"]);
        expect(list.lines.value.map(({ isFresh }) => isFresh)).toEqual([false, false, false, true]);
    });

    it("adds a removed folder again as a new one, without its Undo", () => {
        const { list } = shownList();

        list.remove(app);
        succeed(0, [domain, tests]);
        list.add("app", {});
        succeed(1, [app, domain, tests]);

        expect(shownOf(list)).toEqual(["domain", "tests", "app"]);
    });

    it("gives the reason of a refusal to who added the folder, and not to the page", () => {
        const { list, saves } = shownList();
        const take = vi.fn();
        const refused = vi.fn();

        list.add("../other", { take, refuse: refused });
        refuse(0, "Outside the project");

        expect(refused).toHaveBeenCalledExactlyOnceWith("Outside the project");
        expect(take).not.toHaveBeenCalled();
        expect(saves.refusal.value).toBeNull();
    });

    it("shows a folder again when removing it is refused, with the reason on the page", () => {
        const { list, saves } = shownList();

        list.remove(app);
        refuse(0, "Try again");

        expect(shownOf(list)).toEqual(["app", "domain", "tests"]);
        expect(saves.refusal.value?.title).toBe("Try again");
    });

    it("shows a folder again when the save got lost without an answer", () => {
        const { list } = shownList();

        list.remove(app);
        posts[0]!.visit.onFinish();

        expect(shownOf(list)).toEqual(["app", "domain", "tests"]);
    });

    it("takes no change for saved that the page that came back does not have", () => {
        const { list, saves } = shownList();
        const answer = { take: vi.fn(), fail: vi.fn() };

        list.add("spec", answer);
        succeed(0, [app, domain, tests]);

        expect(answer.take).not.toHaveBeenCalled();
        expect(answer.fail).toHaveBeenCalledOnce();
        expect(saves.status.value).toBe("idle");

        list.remove(app);
        succeed(1, [app, domain, tests]);

        expect(shownOf(list)).toEqual(["app", "domain", "tests"]);
    });
});
