// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { CodeAnswerData } from "@generated/types/code";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, usePage: () => ({ props: {} }) }));

const { default: FileTree } = await import("./FileTree.vue");

function folder(path: string, entries: [string, string, boolean?][]): CodeAnswerData {
    const read = entries.map(([name, type, isPrivate = false]) => ({ name, type, isPrivate }));

    return {
        type: "folder",
        path,
        folder: { entries: read, isCut: false },
        file: null,
        refusal: null,
    } as CodeAnswerData;
}

const READ = new Map([
    [
        "",
        folder("", [
            ["web", "folder"],
            [".env", "file", true],
            ["a.md", "file"],
        ]),
    ],
    ["web", folder("web", [["b.ts", "file"]])],
]);

function tree(folders: string[], current: string | null = null, read = (path: string) => READ.get(path)) {
    return mount(FileTree, { props: { folders, current, read }, attachTo: document.body });
}

it("opens a folder and a file, and never a private one", async () => {
    const view = tree(["web"], "web/b.ts");

    await view.get('[data-path="web"]').trigger("click");
    await view.get('[data-path="a.md"]').trigger("click");
    await view.get('[data-path=".env"]').trigger("click");

    expect(view.emitted("toggle")).toEqual([["web"]]);
    expect(view.emitted("open")).toEqual([["a.md"]]);
    expect(view.get('[data-path=".env"]').text()).toContain("Private");
    expect(view.get('[aria-selected="true"]').attributes("data-path")).toBe("web/b.ts");
});

it("offers the folder of the project when the copy is not there", () => {
    const answer = { type: "folder", path: "", folder: null, file: null, refusal: "copy_away" } as CodeAnswerData;
    const otherFolder = { label: "Atlas", address: "/chats/1/code?folder=project", isShown: false };
    const view = mount(FileTree, { props: { folders: [], current: null, read: () => answer, otherFolder } });

    expect(view.find('[role="tree"]').exists()).toBe(false);
    expect(view.get("[data-other-folder]").text()).toBe("Atlas");
});

it("walks with the arrow keys through what shows, one stop for the tab key", async () => {
    const view = tree(["web"]);
    const list = view.get('[role="tree"]');
    const press = async (key: string) => {
        await list.trigger("keydown", { key });
        await vi.waitFor(() => expect(document.activeElement?.getAttribute("tabindex")).toBe("0"));

        return document.activeElement?.getAttribute("data-path");
    };

    expect(view.findAll('[tabindex="0"]').map((line) => line.attributes("data-path"))).toEqual(["web"]);
    expect(await press("ArrowDown")).toBe("web/b.ts");
    expect(await press("ArrowLeft")).toBe("web");
    expect(await press("End")).toBe("a.md");

    await list.trigger("keydown", { key: "Home" });
    await list.trigger("keydown", { key: "ArrowLeft" });

    expect(view.emitted("toggle")).toEqual([["web"]]);
});

it("says in place of the tree that the machine is away, and tries again", async () => {
    const refused = { type: "folder", path: "", folder: null, file: null, refusal: "not_connected" } as CodeAnswerData;
    const view = tree([], null, () => refused);

    expect(view.find('[role="tree"]').exists()).toBe(false);
    expect(view.text()).toContain("Not connected");

    await view.get("button").trigger("click");

    expect(view.emitted("retry")).toEqual([[""]]);
});
