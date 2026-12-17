// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";

type ReloadOptions = {
    only: string[];
    data: Record<string, string>;
    onSuccess: () => void;
    onError: (errors: Record<string, string>) => void;
    onHttpException: () => boolean;
    onCancelToken: (token: { cancel: () => void }) => void;
    onFinish: () => void;
};

const reload = vi.fn<(options: ReloadOptions) => void>();
const replaceProp = vi.fn<(name: string, change: (value: unknown) => unknown) => void>();

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: ReloadOptions) => reload(options),
        replaceProp: (name: string, change: (value: unknown) => unknown) => replaceProp(name, change),
    },
}));

const { default: ReadingDialog } = await import("./ReadingDialog.vue");

const props = {
    title: "Changes",
    only: "changes",
    values: { record: "01JAAAAAAAAAAAAAAAAAAAAAAA" },
    waitingText: "Reading the changes",
    closeLabel: "Close",
};

const slots = {
    default: "<p data-read-content>src/A.php</p>",
    actions: "<span data-read-action>Publish</span>",
};

/** The options of the newest read. */
function lastRead(): ReloadOptions {
    const options = reload.mock.calls.at(-1)?.[0];

    if (options === undefined) throw new Error("Nothing was read.");

    return options;
}

describe("ReadingDialog", () => {
    it("reads its value with its record when it opens and waits until the read ends", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, { attachTo: document.body, props, slots });

        expect(lastRead()).toMatchObject({ only: ["changes"], data: { record: props.values.record } });
        expect(document.body.querySelector("[data-reading-wait]")?.getAttribute("aria-label")).toBe(props.waitingText);
        expect(document.body.querySelector("[data-read-content]")).toBeNull();
        expect(document.body.querySelector("[data-read-action]")).toBeNull();

        lastRead().onSuccess();
        await nextTick();

        expect(document.body.querySelector("[data-reading-wait]")).toBeNull();
        expect(document.body.querySelector("[data-read-content]")).not.toBeNull();
        expect(document.body.querySelector("[data-read-action]")).not.toBeNull();
        view.unmount();
    });

    it("says what went wrong and reads again on Try again", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, { attachTo: document.body, props, slots });

        expect(lastRead().onHttpException()).toBe(false);
        await nextTick();

        expect(document.body.querySelector("[data-reading-failure]")).not.toBeNull();
        expect(document.body.querySelector("[data-read-content]")).toBeNull();

        document.body.querySelector<HTMLElement>("[data-reading-retry]")?.click();
        await nextTick();

        expect(reload).toHaveBeenCalledTimes(2);
        expect(document.body.querySelector("[data-reading-wait]")).not.toBeNull();

        lastRead().onSuccess();
        await nextTick();

        expect(document.body.querySelector("[data-read-content]")).not.toBeNull();
        view.unmount();
    });

    it("shows the refusal the read came back with", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, { attachTo: document.body, props, slots });

        lastRead().onError({ form: "Git could not read the folder." });
        await nextTick();

        expect(document.body.querySelector("[data-reading-failure]")?.textContent).toContain(
            "Git could not read the folder.",
        );
        view.unmount();
    });

    it("reads again with the new values while the read content stays", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, { attachTo: document.body, props, slots });

        lastRead().onSuccess();
        await view.setProps({ values: { agent: "01JB" } });

        expect(lastRead()).toMatchObject({ only: ["changes"], data: { agent: "01JB" } });
        expect(document.body.querySelector("[data-read-content]")).not.toBeNull();
        view.unmount();
    });

    it("cancels the read an input change supersedes and ignores its answer", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, { attachTo: document.body, props, slots });
        const first = lastRead();
        const cancel = vi.fn();

        first.onCancelToken({ cancel });
        await view.setProps({ values: { agent: "01JB" } });

        expect(cancel).toHaveBeenCalledOnce();

        lastRead().onSuccess();
        first.onHttpException();
        await nextTick();

        expect(document.body.querySelector("[data-reading-failure]")).toBeNull();
        expect(document.body.querySelector("[data-read-content]")).not.toBeNull();
        view.unmount();
    });

    it("tells its content while a newer read runs", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, {
            attachTo: document.body,
            props,
            slots: { default: `<template #default="{ isReading }"><p :data-reading-now="isReading">x</p></template>` },
        });

        lastRead().onSuccess();
        await nextTick();
        expect(document.body.querySelector("[data-reading-now]")?.getAttribute("data-reading-now")).toBe("true");

        lastRead().onFinish();
        await nextTick();
        expect(document.body.querySelector("[data-reading-now]")?.getAttribute("data-reading-now")).toBe("false");
        view.unmount();
    });

    it("reads once more after the running read when its revision moves on meanwhile", async () => {
        reload.mockClear();

        const view = mount(ReadingDialog, { attachTo: document.body, props: { ...props, revision: 0 }, slots });

        await view.setProps({ revision: 1 });
        await view.setProps({ revision: 2 });

        expect(reload).toHaveBeenCalledTimes(1);

        lastRead().onSuccess();
        lastRead().onFinish();

        expect(reload).toHaveBeenCalledTimes(2);
        view.unmount();
    });

    it("leaves the value it read behind when it is not transient, and forgets only its own when it is", () => {
        replaceProp.mockClear();

        mount(ReadingDialog, { attachTo: document.body, props, slots }).unmount();

        expect(replaceProp).not.toHaveBeenCalled();

        mount(ReadingDialog, { attachTo: document.body, props: { ...props, transient: true }, slots }).unmount();

        const change = replaceProp.mock.calls.at(-1)?.[1];
        expect(change?.({ id: props.values.record })).toBeNull();
        expect(change?.({ id: "01JZZZZZZZZZZZZZZZZZZZZZZZ" })).toEqual({ id: "01JZZZZZZZZZZZZZZZZZZZZZZZ" });
    });
});
