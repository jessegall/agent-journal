// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { ReloadOptions } from "@inertiajs/core";
import type { CodeAnswerData } from "@generated/types/code";

const reload = vi.hoisted(() => vi.fn<(options: ReloadOptions) => void>());
const listeners = vi.hoisted(() => new Map<string, (payload?: unknown) => void>());

vi.mock("@shared/partialReloads", () => ({ reloadProps: reload }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: (payload?: unknown) => void) => listeners.set(event, listener),
}));

const { useProjectFiles } = await import("./useProjectFiles");

const LIMITS = { mostFolders: 50, mostFiles: 10 };

let project = 0;

function editor(projectId = `p${++project}`) {
    let files = null as ReturnType<typeof useProjectFiles> | null;

    mount(
        defineComponent({
            setup() {
                files = useProjectFiles(projectId, LIMITS);
                files.ask([{ type: "folder", path: "" }]);

                return () => h("div");
            },
        }),
    );

    const show = (answer: CodeAnswerData | null, path: string, type = "file", read = readOf(path)) =>
        listeners.get(".CodeAnswerShown")?.({ filesKey: projectId, type, path, answer, read });

    return { files: files!, show };
}

type Asked = { folders: string[]; files: string[]; read: string };

/** What each request asked for. */
function requests(): Asked[] {
    return reload.mock.calls.map(([options]) => options.data as Asked);
}

/** The name of the last read that asked for the path. */
function readOf(path: string): string | undefined {
    return requests().findLast(({ folders, files }) => [...(folders ?? []), ...(files ?? [])].includes(path))?.read;
}

function ask(files: ReturnType<typeof useProjectFiles>, path: string): string {
    files.ask([{ type: "file", path }]);

    return readOf(path)!;
}

function fetched(call: number, ...answers: CodeAnswerData[]): void {
    reload.mock.calls[call][0].onSuccess?.({ props: { answers } } as never);
}

function text(path: string, value: string): CodeAnswerData {
    const file = { type: "text", version: value, text: value, media: null, content: null };

    return { type: "file", path, folder: null, file, refusal: null } as CodeAnswerData;
}

function refused(path: string, refusal: string): CodeAnswerData {
    return { type: "file", path, folder: null, file: null, refusal } as CodeAnswerData;
}

beforeEach(() => reload.mockClear());

it("opens a file with one request, and nothing more when the answer came whole", () => {
    const { files, show } = editor();

    reload.mockClear();
    files.ask([{ type: "file", path: "a.ts" }]);
    show(text("a.ts", "a"), "a.ts");

    expect(reload).toHaveBeenCalledTimes(1);
    expect(reload.mock.calls[0][0]).toMatchObject({ only: ["isReading"], data: { folders: [], files: ["a.ts"] } });
    expect(files.file("a.ts")?.file?.text).toBe("a");
});

it("fetches an answer that was too big to send, once", () => {
    const { files, show } = editor();

    reload.mockClear();
    files.ask([{ type: "file", path: "big.ts" }]);
    show(null, "big.ts");

    expect(reload).toHaveBeenCalledTimes(2);

    reload.mock.calls[1][0].onSuccess?.({ props: { answers: [text("big.ts", "big")] } } as never);

    expect(files.file("big.ts")?.file?.text).toBe("big");
});

it("asks again for what did not come once the tab listens, and only for that", () => {
    const { files, show } = editor();

    files.ask([{ type: "file", path: "a.ts" }]);
    show(text("a.ts", "a"), "a.ts");
    reload.mockClear();
    listeners.get(".pusher:subscription_succeeded")?.();

    expect(reload.mock.calls.map(([options]) => options.data)).toMatchObject([{ folders: [""], files: [] }]);
});

it("keeps a file that is shown while the program starts again, and takes nothing of another project", () => {
    const { files, show } = editor();
    const read = ask(files, "a.ts");

    show(text("a.ts", "a"), "a.ts");
    show(refused("a.ts", "preparing"), "a.ts");
    listeners.get(".CodeAnswerShown")?.({
        filesKey: "other",
        type: "file",
        path: "a.ts",
        answer: text("a.ts", "b"),
        read,
    });

    expect(files.file("a.ts")?.file?.text).toBe("a");

    show(refused("a.ts", "missing"), "a.ts");

    expect(files.file("a.ts")?.refusal).toBe("missing");
});

it("tries again as a person, and reads by itself what waited for the program", () => {
    const { files, show } = editor();

    ask(files, "a.ts");
    ask(files, "b.ts");
    show(refused("a.ts", "program_unavailable"), "a.ts");
    show(refused("b.ts", "missing"), "b.ts");
    reload.mockClear();
    files.retry([{ type: "file", path: "a.ts" }]);

    expect(reload.mock.calls[0][0].data).toMatchObject({ files: ["a.ts"], again: 1 });

    show(refused("a.ts", "program_unavailable"), "a.ts");
    reload.mockClear();
    files.askUnloadable();

    expect(reload).toHaveBeenCalledTimes(1);
    expect(reload.mock.calls[0][0].data).toMatchObject({ folders: [], files: ["a.ts"] });
});

it("keeps the answer to the latest read of a path when an earlier one comes after it", () => {
    const { files, show } = editor();
    const first = ask(files, "a.ts");
    const second = ask(files, "a.ts");

    expect(second).not.toBe(first);

    show(text("a.ts", "new"), "a.ts", "file", second);
    show(text("a.ts", "old"), "a.ts", "file", first);
    show(refused("a.ts", "missing"), "a.ts", "file", first);

    expect(files.file("a.ts")?.file?.text).toBe("new");
});

it("drops a big answer that was fetched after a later read came, also when nothing was kept", () => {
    const { files, show } = editor();

    reload.mockClear();
    ask(files, "big.ts");
    show(null, "big.ts");
    ask(files, "big.ts");
    show(text("big.ts", "small"), "big.ts");
    fetched(1, text("big.ts", "big"));
    fetched(1);

    expect(files.file("big.ts")?.file?.text).toBe("small");
});

it("fetches two big answers of one path by their own reads, and shows the latest", () => {
    const { files, show } = editor();

    reload.mockClear();

    const first = ask(files, "big.ts");

    show(null, "big.ts");

    const second = ask(files, "big.ts");

    show(null, "big.ts");

    expect([1, 3].map((call) => (reload.mock.calls[call][0].data as { read: string }).read)).toEqual([first, second]);

    fetched(3, text("big.ts", "new"));
    fetched(1, text("big.ts", "old"));

    expect(files.file("big.ts")?.file?.text).toBe("new");
});

it("holds nothing that was fetched for the project that was shown before", () => {
    const before = editor();

    reload.mockClear();
    ask(before.files, "big.ts");
    before.show(null, "big.ts");

    const after = editor();

    fetched(1, text("big.ts", "other project"));

    expect(after.files.file("big.ts")).toBeUndefined();
});

it("keeps a delivered answer when the read that brought it fails later", () => {
    const { files, show } = editor();

    reload.mockClear();
    files.ask(["a.ts", "b.ts", "big.ts"].map((path) => ({ type: "file" as const, path })));

    const read = readOf("a.ts")!;

    show(text("a.ts", "a"), "a.ts");
    show(null, "big.ts");
    fetched(1, text("big.ts", "big"));
    show(refused("b.ts", "preparing"), "b.ts");

    for (const path of ["a.ts", "b.ts", "big.ts"]) show(refused(path, "unreadable"), path, "file", read);

    expect(files.file("a.ts")?.file?.text).toBe("a");
    expect(files.file("big.ts")?.file?.text).toBe("big");
    expect(files.file("b.ts")?.refusal).toBe("unreadable");

    ask(files, "a.ts");
    show(refused("a.ts", "unreadable"), "a.ts");

    expect(files.file("a.ts")?.refusal).toBe("unreadable");
});

it.each([11, 30])("asks again for %i files that did not come in requests the server takes, each once", (count) => {
    const { files, show } = editor();
    const paths = Array.from({ length: count }, (_, number) => `${number}.ts`);

    for (const path of paths) ask(files, path);

    files.ask([{ type: "folder", path: "web" }]);
    reload.mockClear();
    listeners.get(".pusher:subscription_succeeded")?.();

    const again = requests();

    expect(Math.max(...again.map(({ files }) => files.length))).toBeLessThanOrEqual(LIMITS.mostFiles);
    expect(again.flatMap(({ files }) => files)).toEqual(paths);
    expect(again.flatMap(({ folders }) => folders)).toEqual(["", "web"]);

    for (const path of paths) show(text(path, path), path);
    for (const path of ["", "web"]) show({ ...refused(path, "missing"), type: "folder" }, path, "folder");

    reload.mockClear();
    listeners.get(".pusher:subscription_succeeded")?.();

    expect(reload).not.toHaveBeenCalled();
    expect(paths.map((path) => files.file(path)?.file?.text)).toEqual(paths);
});

it("asks no more for a file whose tab was closed or a folder that was folded", () => {
    const { files } = editor();

    ask(files, "kept.ts");
    ask(files, "closed.ts");
    files.ask([{ type: "folder", path: "folded" }]);
    files.keepOnly({ folders: [""], files: ["kept.ts"] });
    reload.mockClear();
    listeners.get(".pusher:subscription_succeeded")?.();

    expect(requests()).toMatchObject([{ folders: [""], files: ["kept.ts"] }]);
});
