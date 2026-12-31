// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { h, nextTick } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { PageActionData, RecordReaderData } from "@/generated/types/core";
import { translate } from "@/shared/translate";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
}));

const { default: RecordReader } = await import("@components/reader/RecordReader.vue");

const KEY = "record-details";
const HEADER_MENU = "[data-record-header] [data-details-menu]";
const COLUMN = "[data-reader-facts]";

const priority = {
    title: "Priority",
    mark: "priority",
    choices: [{ label: "High", action: {} as PageActionData, isCurrent: true, level: 30, line: null }],
};

const task: RecordReaderData = {
    title: "Fix the socket",
    facts: [],
    fields: [
        { label: "Added", value: "2026-12-28T23:17:00+01:00", isTime: true, isCopyable: false },
        { label: "Assignee", value: "Nora", isTime: false, isCopyable: false },
        { label: "Project", value: "Journal", isTime: false, isCopyable: false },
    ],
    settings: [priority],
    pills: [],
    sections: [],
    factSections: [],
    notices: [],
    textBlocks: [],
    contextMenu: null,
    menu: null,
} as unknown as RecordReaderData;

let view: VueWrapper;

function open(...readers: Partial<RecordReaderData>[]): void {
    const Page = () => readers.map((reader) => h(RecordReader, { reader: { ...task, ...reader } }));

    view = mount(hosted(Page), { attachTo: document.body });
}

async function choose(menu: string, place: string): Promise<void> {
    await view.get(`${menu} button`).trigger("click");
    await view.get(`${menu} [data-details-place="${place}"]`).trigger("click");
    await nextTick();
}

function fitsColumn(isRoomy: boolean): void {
    vi.spyOn(Element.prototype, "getClientRects").mockImplementation(function (this: Element) {
        const isInColumn = this.closest(COLUMN) !== null;
        const isProbe = this.matches("[data-column-room]");
        const isShown = isProbe || isInColumn ? isRoomy : !isRoomy || view.find(COLUMN).exists() === false;

        return (isShown ? [new DOMRect()] : []) as unknown as DOMRectList;
    });
}

async function placesIn(menu: string): Promise<[string, string | undefined][]> {
    await view.get(`${menu} button`).trigger("click");

    return view
        .findAll(`${menu} [data-details-place]`)
        .map((place) => [place.text(), place.attributes("aria-checked")]);
}

beforeEach(() => window.localStorage.clear());

afterEach(() => {
    view.unmount();
    vi.restoreAllMocks();
});

describe("DetailsMenu", () => {
    it("starts beside the text, with the present place ticked in the column", async () => {
        open({});
        fitsColumn(true);

        expect(await placesIn(COLUMN)).toEqual([
            [translate("core.frontend.reader.details_menu.beside"), "true"],
            [translate("core.frontend.reader.details_menu.top"), "false"],
            ["Hidden", "false"],
        ]);
        expect(view.get(COLUMN).text()).toContain("Nora");
        expect(view.find("[data-reader-glance]").exists()).toBe(false);
    });

    it("stands on top without room for the column, and keeps its menu in the header there", () => {
        open({});

        const onTop = ["[data-reader-fact-row]", "[data-reader-few-fields]", "[data-reader-times]", HEADER_MENU];

        // Only the width of the reader decides here, so what is asked of its style is all there is to see.
        expect(onTop.map((part) => view.get(part).classes().includes("@3xl:hidden"))).toEqual([true, true, true, true]);
        expect(view.get(COLUMN).classes()).toEqual(expect.arrayContaining(["hidden", "@3xl:flex"]));
    });

    it("offers no column without room for it, ticks what is shown and keeps what the viewer chose", async () => {
        open({});
        fitsColumn(false);

        expect(await placesIn(HEADER_MENU)).toEqual([
            [translate("core.frontend.reader.details_menu.top"), "true"],
            ["Hidden", "false"],
        ]);

        await view.get(`${HEADER_MENU} [data-details-place="top"]`).trigger("click");

        expect(view.find(COLUMN).exists()).toBe(true);
        expect(window.localStorage.getItem(KEY)).not.toBe("top");
    });

    it("stands on top at every width once the viewer wants it there", async () => {
        open({});
        fitsColumn(true);
        await choose(COLUMN, "top");

        expect(view.find(COLUMN).exists()).toBe(false);
        expect(view.get("[data-reader-fact-row]").text()).toContain("High");
        expect(view.get("[data-reader-few-fields]").text()).toContain("Nora");
        expect(view.html()).not.toContain("@3xl:hidden");
    });

    it("says the priority and the assignee on one line once hidden, and shows all of it on a phone", async () => {
        open({});
        fitsColumn(true);
        await choose(COLUMN, "hidden");

        expect(view.find(COLUMN).exists()).toBe(false);
        expect(view.get("[data-reader-meta] [data-reader-glance]").text()).toBe("HighNora");
        expect(view.get("[data-reader-glance]").classes()).toContain("max-[760px]:hidden");
        expect(view.get("[data-reader-fact-row]").classes()).toContain("min-[761px]:hidden");
    });

    it("opens every record at the place this browser keeps, from the first drawing on", async () => {
        open({});
        fitsColumn(true);
        await choose(COLUMN, "hidden");
        expect(window.localStorage.getItem(KEY)).toBe("hidden");
        view.unmount();

        open({ title: "Another record" });

        expect(view.find(COLUMN).exists()).toBe(false);
        expect(view.get("[data-reader-glance]").text()).toContain("Nora");
    });

    it("changes the place in every record of the page at once", async () => {
        open({ title: "On the page" }, { title: "In the panel" });
        fitsColumn(true);
        await choose(COLUMN, "top");

        expect(view.findAll("[data-reader]")).toHaveLength(2);
        expect(view.find(COLUMN).exists()).toBe(false);
    });

    it("keeps the focus on its button as that goes to the header and back", async () => {
        open({});
        fitsColumn(true);

        await choose(COLUMN, "hidden");
        expect(document.activeElement).toBe(view.get(`${HEADER_MENU} button`).element);

        await choose(HEADER_MENU, "beside");
        expect(document.activeElement).toBe(view.get(`${COLUMN} [data-details-menu] button`).element);
    });

    it("has no menu for a record without details, or one that folds them below its text", () => {
        open({ fields: [], settings: [] }, { foldedFacts: "Details" });

        expect(view.find("[data-details-menu]").exists()).toBe(false);
    });
});
