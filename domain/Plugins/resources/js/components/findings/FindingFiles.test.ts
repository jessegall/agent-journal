// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { FindingFileData } from "@generated/types/plugins";
import { NO_FILTER } from "../../composables/findingLinks";
import { useFindingSelection } from "../../composables/findingSelection";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    router: { on: () => () => undefined },
    usePage: () => ({ props: {} }),
}));

const { default: FindingFiles } = await import("./FindingFiles.vue");

const file: FindingFileData = {
    path: "domain/Orders/src/Order.php",
    folder: "domain/Orders",
    count: 3,
    firstId: "first",
    rules: [{ value: "wide", label: "Wide", skill: null, count: 3 }],
    task: null,
};

let shown: VueWrapper | null = null;

function show(runId: string) {
    const selection = useFindingSelection(
        () => runId,
        () => NO_FILTER,
    );
    const props = { files: [file], fileCount: 1, opened: null, openedPath: null, canGive: true, moreHref: "/more" };
    const files = mount(FindingFiles, {
        props: { ...props, selection, hrefOf: (id: string) => `/findings/${id}` },
        attachTo: document.body,
    });

    shown = files;

    return { files, selection };
}

async function pressInMenu(files: VueWrapper, key: string): Promise<void> {
    await files.get("[data-finding-file] > div").trigger("contextmenu");

    const item = document.querySelector('[role="menu"] [aria-keyshortcuts="C"]');
    item?.dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true }));
}

describe("FindingFiles", () => {
    afterEach(() => shown?.unmount());

    it("picks and gives the file of the open menu with the key the item shows", async () => {
        const { files, selection } = show("menu");

        await pressInMenu(files, "x");
        await pressInMenu(files, "g");

        expect(selection.isPicked(file.path)).toBe(true);
        expect(files.emitted("give")).toEqual([[file]]);
    });

    it("picks the file that has the focus", async () => {
        const { files, selection } = show("row");

        await files.get("[data-finding-file-open]").trigger("keydown", { key: "x" });

        expect(selection.isPicked(file.path)).toBe(true);
    });
});
