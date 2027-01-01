// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { ReloadOptions } from "@inertiajs/core";
import type { ProjectNamesData } from "@generated/types/projects";

const reload = vi.hoisted(() => vi.fn<(options: ReloadOptions) => void>());
const listeners = vi.hoisted(() => new Map<string, (payload?: unknown) => void>());

vi.mock("@shared/partialReloads", () => ({ reloadProps: reload }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: (payload?: unknown) => void) => listeners.set(event, listener),
}));

const { default: CodeSearch } = await import("./CodeSearch.vue");

const RUN = vi.fn();
let view: VueWrapper;

function open(tab = "files"): void {
    view = mount(CodeSearch, {
        attachTo: document.body,
        props: {
            open: true,
            tab,
            filesKey: "p1",
            current: "src/Money.php",
            openFiles: ["src/Money.php", "src/Open.php"],
            recent: ["src/Invoice.php"],
            knownFiles: () => ["src/Invoice.php", "src/Money.php"],
            actions: [{ label: "Toggle files", run: RUN }],
        } as never,
    });
}

async function type(words: string): Promise<void> {
    const field = document.body.querySelector<HTMLInputElement>("[data-search-input]")!;

    field.value = words;
    field.dispatchEvent(new Event("input"));
    await nextTick();
    await vi.advanceTimersByTimeAsync(200);
}

async function press(key: string): Promise<void> {
    const event = new KeyboardEvent("keydown", { key, bubbles: true, cancelable: true });

    document.body.querySelector("[data-search-input]")!.dispatchEvent(event);
    await nextTick();
}

function asked(): { handle: string; query: string } {
    return (reload.mock.calls.at(-1)![0].data as { search: { handle: string; query: string } }).search;
}

async function answer(path: string, names: Partial<ProjectNamesData> | null, refusal: string | null = null) {
    const whole = names && {
        files: [],
        more: 0,
        listed: 1,
        isReading: false,
        isCut: false,
        isRestarted: false,
        ...names,
    };
    const sent = {
        type: "names",
        path,
        filesKey: "p1",
        answer: { type: "names", path, names: whole, text: null, refusal },
    };

    listeners.get(".CodeAnswerShown")!(sent);
    await nextTick();
}

function rows(): string[] {
    return Array.from(document.body.querySelectorAll('[role="option"]')).map(
        (row) => row.textContent?.replace(/\s+/g, " ").trim() ?? "",
    );
}

describe("CodeSearch", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        reload.mockClear();
    });

    afterEach(() => {
        view.unmount();
        document.body.innerHTML = "";
        vi.useRealTimers();
    });

    it("shows the files visited last and asks nothing before something is typed", () => {
        open();

        expect(rows()).toEqual(["Invoice.phpsrc", "Open.phpsrc"]);
        expect(reload).not.toHaveBeenCalled();
    });

    it("asks once typing rests and opens the chosen file on its line", async () => {
        open();
        await type("inv:42");

        expect(reload).toHaveBeenCalledTimes(1);
        expect(asked().query).toBe("inv");

        await answer(asked().handle, { files: [{ path: "src/Invoice.php", marks: [4, 5, 6] }] });
        await press("Enter");

        expect(view.emitted("open")).toEqual([["src/Invoice.php", 42]]);
    });

    it("drops the answer to an earlier search, and gives the search up when closed", async () => {
        open();
        await type("in");
        const earlier = asked().handle;

        await type("invoice");
        await answer(earlier, { files: [{ path: "old.ts", marks: [] }] });

        expect(rows()).toEqual([]);

        await view.setProps({ open: false } as never);

        expect(reload.mock.calls.at(-1)![0].data).toEqual({ giveUp: 1 });
    });

    it("searches the open folders when the reader is not able", async () => {
        open();
        await type("money");
        await answer(asked().handle, null, "not_able");

        expect(rows()).toEqual(["Money.phpsrc"]);
    });

    it("adds the lines of each slice of a search for text and opens one on its line", async () => {
        open("text");
        await type("sent");

        const slice = (line: number, next: string | null) => ({
            matches: [{ path: "src/a.ts", line, text: "sent", marks: [0, 4] }],
            searched: 1,
            total: 2,
            skipped: 0,
            isReading: false,
            isCut: false,
            next,
        });
        const send = (text: object) => {
            const answered = { type: "text", path: asked().handle, names: null, text, refusal: null };

            listeners.get(".CodeAnswerShown")!({
                type: "text",
                path: asked().handle,
                filesKey: "p1",
                answer: answered,
            });
        };

        send(slice(3, "0:src/b.ts"));
        send(slice(9, null));
        await nextTick();

        expect(rows()).toEqual(["senta.ts:3", "senta.ts:9"]);

        await press("Enter");

        expect(view.emitted("open")).toEqual([["src/a.ts", 3]]);
    });

    it("moves through the tabs with Tab and runs an action", async () => {
        open("all");
        await press("Tab");
        await press("Tab");

        expect(view.emitted("update:tab")).toBeTruthy();

        await view.setProps({ tab: "actions" } as never);
        await press("Enter");
        await nextTick();

        expect(RUN).toHaveBeenCalledTimes(1);
    });

    it("offers to find the typed words in files, and reads only the files of the chosen type", async () => {
        open("all");
        await type("money");

        document.body
            .querySelectorAll<HTMLElement>('[role="option"]')
            .item(rows().length - 1)
            .click();
        await view.setProps({ tab: view.emitted("update:tab")!.at(-1)![0] } as never);
        await vi.advanceTimersByTimeAsync(200);

        expect(asked()).toMatchObject({ query: "money", text: true, ending: "" });
    });
});
