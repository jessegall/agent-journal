import { beforeEach, describe, expect, it, vi } from "vitest";
import type { PendingVisit } from "@inertiajs/core";

const reload = vi.hoisted(() => vi.fn());
const props = vi.hoisted(() => ({}) as Record<string, unknown>);

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload,
        replaceProp: (name: string, change: () => unknown) => (props[name] = change()),
    },
    usePage: () => ({ props, url: "/projects" }),
}));

const { useDialog, openDialogHeaders } = await import("./useDialog");
const { OpenDialogMiddleware } = await import("@/framework/openDialog");

const dialog = useDialog();
const reference = { key: "projects.delete-project-dialog", recordId: "p1", component: null };
const reply = { openedAs: { key: reference.key, recordId: "p1" }, title: "Delete?" };

function lastRead() {
    return reload.mock.calls.at(-1)?.[0];
}

beforeEach(() => {
    dialog.close();
    reload.mockClear();
    delete props.dialog;
});

describe("the open dialog", () => {
    it("is read by its name and its record in the headers, without a change of the address", () => {
        dialog.open(reference, { title: "Delete", values: { agent: "a1" } });

        expect(lastRead()).toMatchObject({ only: ["dialog"], data: { agent: "a1" }, preserveUrl: true });
        expect(openDialogHeaders()).toEqual({
            "X-Journal-Dialog": "projects.delete-project-dialog",
            "X-Journal-Record": "p1",
        });
        expect(dialog.status.value).toBe("waiting");
    });

    it("names itself on every reload that reads it and on no other", () => {
        const { before } = new OpenDialogMiddleware().handlers();
        const visitOf = (only: string[]) => ({ only, headers: {} }) as unknown as PendingVisit;
        const live = visitOf(["dialog.archive"]);
        const other = visitOf(["results"]);

        dialog.open(reference);
        before?.({ visit: live });
        before?.({ visit: other });

        expect(live.headers).toEqual(openDialogHeaders());
        expect(other.headers).toEqual({});
    });

    it("shows what was read for it, and nothing read for another record", () => {
        dialog.open(reference);
        dialog.take({ ...reply, openedAs: { key: reference.key, recordId: "p2" } });

        expect(dialog.content.value).toBeUndefined();

        dialog.take(reply);

        expect(dialog.content.value).toEqual(reply);
        expect(dialog.status.value).toBe("read");
    });

    it("reads one value of it alone, and nothing of the page behind it", () => {
        dialog.open(reference);
        dialog.take(reply);
        lastRead().onFinish();
        dialog.reload({ only: ["repositories"], data: { words: "api" } });

        expect(lastRead()).toMatchObject({ only: ["dialog.repositories"], data: { words: "api" } });
        expect(dialog.status.value).toBe("read");
    });

    it("reads a part after the whole dialog when both are asked for, the newest of each", () => {
        dialog.open(reference);
        const whole = lastRead();
        dialog.reload({ only: ["repositories"], data: { words: "a" } });
        dialog.reload({ only: ["repositories"], data: { words: "api" } });
        dialog.reload({ only: ["section"] });

        expect(reload).toHaveBeenCalledTimes(1);

        dialog.take(reply);
        whole.onFinish();

        expect(reload.mock.calls.slice(1).map(([asked]) => [asked.only, asked.data])).toEqual([
            [["dialog.repositories"], { words: "api" }],
            [["dialog.section"], {}],
        ]);
    });

    it("keeps what it shows when a part arrives for a page that came without the dialog", () => {
        dialog.open(reference);
        dialog.take(reply);

        dialog.take({ section: { state: "ready" } });

        expect(dialog.content.value).toEqual(reply);
    });

    it("is read again when a visit brought the page without it", () => {
        dialog.open(reference);
        dialog.take(reply);
        reload.mockClear();

        dialog.take(undefined);

        expect(lastRead()).toMatchObject({ only: ["dialog"] });
        expect(dialog.content.value).toEqual(reply);
    });

    it("says what went wrong and reads again", () => {
        dialog.open(reference);
        lastRead().onError({ agent: "This agent is gone." });

        expect(dialog.status.value).toBe("failed");
        expect(dialog.failure.value).toBe("This agent is gone.");

        dialog.reload();

        expect(dialog.status.value).toBe("waiting");
    });

    it("keeps the step that is open when the next one is refused, with nothing read again", () => {
        const next = { ...reference, key: "projects.next-step-dialog" };

        dialog.open(reference, { values: { search: "shed" } });
        dialog.take(reply);
        dialog.open(next, { values: { repository: "octo-test/gone" } });
        lastRead().onError({ repository: "The account has no access." });

        expect(dialog.status.value).toBe("read");
        expect(dialog.content.value).toEqual(reply);
        expect(dialog.opened.value).toMatchObject({ reference, values: { search: "shed" } });
        expect(reload).toHaveBeenCalledTimes(2);
    });

    it("says why the open step is refused when it is read again", () => {
        const next = { ...reference, key: "projects.next-step-dialog" };

        dialog.open(reference);
        dialog.take(reply);
        dialog.open(next);
        dialog.take({ openedAs: { key: next.key, recordId: "p1" } });
        dialog.reload();
        lastRead().onError({ repository: "The account has no access." });

        expect(dialog.status.value).toBe("failed");
        expect(dialog.opened.value?.reference).toEqual(next);
    });

    it("leaves nothing on the page once it closes, and drops the read under way", () => {
        const cancel = vi.fn();

        dialog.open(reference);
        lastRead().onCancelToken({ cancel });
        props.dialog = reply;
        dialog.close();

        expect(cancel).toHaveBeenCalled();
        expect(props.dialog).toBeNull();
        expect(dialog.opened.value).toBeNull();
        expect(openDialogHeaders()).toEqual({});
    });
});
