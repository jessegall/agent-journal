// @vitest-environment happy-dom
import { beforeEach, expect, it, vi } from "vitest";
import { effectScope, nextTick, reactive } from "vue";

const page = vi.hoisted(() => ({ value: null as unknown as { url: string } }));

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page.value,
    router: { push: ({ url }: { url: string }) => (page.value.url = url), on: () => () => undefined },
}));

const { useOpenFiles } = await import("./useOpenFiles");

const ADDRESS = "http://journal.test/projects/p1/code";

function editorAt(path: string, address = ADDRESS) {
    page.value = reactive({ url: `/projects/p1/code${path}` });

    return effectScope().run(() => useOpenFiles("p1", address))!;
}

beforeEach(() => window.localStorage.clear());

it("gives the file in the address a tab and opens the folders above it", () => {
    const files = editorAt("/web/a%20b.ts?x=1");

    expect(files.current.value).toBe("web/a b.ts");
    expect(files.tabs.value).toEqual(["web/a b.ts"]);
    expect(files.folders.value).toEqual(["web"]);
});

it("opens a file behind the one in front, with every sign of its name in the address", async () => {
    const files = editorAt("/a.ts");

    files.open("c.ts");
    await nextTick();
    files.open("a.ts");
    await nextTick();
    files.open("web/what?#.ts");
    await nextTick();

    expect(page.value.url).toBe("/projects/p1/code/web/what%3F%23.ts");
    expect(files.current.value).toBe("web/what?#.ts");
    expect(files.tabs.value).toEqual(["a.ts", "web/what?#.ts", "c.ts"]);
});

it("stays in the folder that was chosen when another file opens", async () => {
    const files = editorAt("/a.ts?folder=project", `${ADDRESS}?folder=project`);

    files.open("b.ts");
    await nextTick();

    expect(page.value.url).toBe("/projects/p1/code/b.ts?folder=project");

    files.closeAll();
    await nextTick();

    expect(page.value.url).toBe("/projects/p1/code?folder=project");
});

it("shows the neighbour of a closed tab, and no file after the last", async () => {
    const files = editorAt("/a.ts");

    files.open("b.ts");
    await nextTick();
    files.close("b.ts");
    await nextTick();

    expect(files.current.value).toBe("a.ts");

    files.close("a.ts");

    expect(files.current.value).toBeNull();
    expect(page.value.url).toBe("/projects/p1/code");
});

it("finds the tabs and open folders again", async () => {
    const files = editorAt("/web/a.ts");

    files.open("b.ts");
    files.toggleFolder("app");
    await nextTick();

    const again = editorAt("");

    expect(again.tabs.value).toEqual(["web/a.ts", "b.ts"]);
    expect(again.folders.value).toEqual(["web", "app"]);
    expect(again.current.value).toBeNull();
});

it("closes the tabs on one side, and opens the tab asked about only when the open file closed with them", async () => {
    const files = editorAt("/a.ts");

    for (const path of ["b.ts", "c.ts", "d.ts"]) {
        files.open(path);
        await nextTick();
    }

    files.closeLeft("b.ts");
    await nextTick();

    expect(files.tabs.value).toEqual(["b.ts", "c.ts", "d.ts"]);
    expect(files.current.value).toBe("d.ts");

    files.closeRight("b.ts");
    await nextTick();

    expect(files.tabs.value).toEqual(["b.ts"]);
    expect(files.current.value).toBe("b.ts");
});
