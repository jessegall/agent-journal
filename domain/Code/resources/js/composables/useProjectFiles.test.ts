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

let project = 0;

function editor(projectId = `p${++project}`) {
    let files = null as ReturnType<typeof useProjectFiles> | null;

    mount(
        defineComponent({
            setup() {
                files = useProjectFiles(projectId);
                files.ask([{ type: "folder", path: "" }]);

                return () => h("div");
            },
        }),
    );

    const show = (answer: CodeAnswerData | null, path: string, type = "file") =>
        listeners.get(".CodeAnswerShown")?.({ filesKey: projectId, type, path, answer });

    return { files: files!, show };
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

    expect(reload.mock.calls.map(([options]) => options.data)).toEqual([{ folders: [""], files: [] }]);
});

it("keeps a file that is shown while the program starts again, and takes nothing of another project", () => {
    const { files, show } = editor();

    show(text("a.ts", "a"), "a.ts");
    show(refused("a.ts", "preparing"), "a.ts");
    listeners.get(".CodeAnswerShown")?.({ filesKey: "other", type: "file", path: "a.ts", answer: text("a.ts", "b") });

    expect(files.file("a.ts")?.file?.text).toBe("a");

    show(refused("a.ts", "missing"), "a.ts");

    expect(files.file("a.ts")?.refusal).toBe("missing");
});

it("tries again as a person, and reads by itself what waited for the program", () => {
    const { files, show } = editor();

    show(refused("a.ts", "program_unavailable"), "a.ts");
    show(refused("b.ts", "missing"), "b.ts");
    reload.mockClear();
    files.retry([{ type: "file", path: "a.ts" }]);

    expect(reload.mock.calls[0][0].data).toMatchObject({ files: ["a.ts"], again: 1 });

    show(refused("a.ts", "program_unavailable"), "a.ts");
    reload.mockClear();
    files.askUnloadable();

    expect(reload).toHaveBeenCalledTimes(1);
    expect(reload.mock.calls[0][0].data).toEqual({ folders: [], files: ["a.ts"] });
});
