// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { PageActionData } from "@/generated/types/core";
import { offerPageDialogs, providePageActions, useHostedPageActions } from "./usePageActions";

let pageUrl = "/projects/p1";

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ url: pageUrl }),
}));

function actionOf(dialog: string, href: string | null): PageActionData {
    return {
        label: "Delete",
        icon: null,
        href,
        dialog: { key: dialog },
        options: [],
        isDrafted: false,
        optionsLabel: null,
        only: [],
        method: "get",
        confirm: null,
        isDownload: false,
        isDangerous: true,
        disabledReason: null,
        key: null,
    };
}

/** A shell with a menu outside its page, and the dialogs the page opened. */
function shellWith(declared: string[]) {
    const opened: (string | null)[] = [];
    let choose: (action: PageActionData) => void = () => undefined;

    const Page = defineComponent(() => {
        offerPageDialogs({
            declares: (action) => declared.includes(action.dialog?.key ?? ""),
            open: (action) => opened.push(action.dialog?.key ?? null),
        });

        return () => h("main");
    });

    const ShellMenu = defineComponent(() => {
        const actions = useHostedPageActions();
        choose = (action) => actions.choose(action, []);

        return () => h("nav");
    });

    mount(
        defineComponent(() => {
            providePageActions();

            return () => [h(Page), h(ShellMenu)];
        }),
    );

    return { opened, choose: (action: PageActionData) => choose(action) };
}

describe("a dialog of the page opened from the shell's menu", () => {
    beforeEach(() => {
        pageUrl = "/projects/p1";
    });

    it("opens when the open page declares it", () => {
        const shell = shellWith(["projects.delete.p1"]);

        shell.choose(actionOf("projects.delete.p1", "/projects/p1"));

        expect(shell.opened).toEqual(["projects.delete.p1"]);
    });

    it("goes to the page that declares it and opens it there", async () => {
        const declared: string[] = [];
        const shell = shellWith(declared);
        const visit = vi.spyOn(router, "visit").mockImplementation((_, options) => {
            declared.push("projects.delete.p2");
            void options?.onSuccess?.({} as never);
        });

        shell.choose(actionOf("projects.delete.p2", "/projects/p2"));
        await flushPromises();

        expect(visit.mock.calls[0]?.[0]).toBe("/projects/p2");
        expect(shell.opened).toEqual(["projects.delete.p2"]);
    });

    it("goes to the page of another record even when the open page declares a dialog of that name", async () => {
        const shell = shellWith(["projects.send"]);
        const visit = vi.spyOn(router, "visit").mockImplementation(() => undefined);

        shell.choose(actionOf("projects.send", "/projects/p2"));
        await flushPromises();

        expect(shell.opened).toEqual([]);
        expect(visit.mock.calls.at(-1)?.[0]).toBe("/projects/p2");
    });
});
