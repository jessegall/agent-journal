// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { PageActionData } from "@/generated/types/core";

const reload = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    router: { reload, visit: vi.fn(), replaceProp: vi.fn() },
    usePage: () => ({ url: "/projects", props: {} }),
}));

const { FormMissing, providePageActions, useHostedPageActions } = await import("./usePageActions");
const { useDialog } = await import("./useDialog");

const component = { owner: null, path: "components/deletion/DeleteDialog" };

function actionOf(dialog: PageActionData["dialog"]): PageActionData {
    return {
        label: "Delete",
        icon: null,
        href: null,
        dialog,
        options: [],
        isDrafted: false,
        optionsLabel: null,
        only: [],
        method: "get",
        confirm: null,
        isDownload: false,
        isDangerous: true,
        disabledReason: null,
        adds: null,
        key: null,
    } as PageActionData;
}

/** Chooses the action in a menu that stands outside every page. */
function choose(action: PageActionData): void {
    const Menu = defineComponent(() => {
        useHostedPageActions().choose(action, []);

        return () => h("nav");
    });

    mount(
        defineComponent(() => {
            providePageActions();

            return () => h(Menu);
        }),
    );
}

describe("an action that opens a dialog", () => {
    beforeEach(() => useDialog().close());

    it("opens it over the page that is open, whatever page the record has", () => {
        choose(actionOf({ key: "projects.delete-project-dialog", recordId: "p1", component }));

        expect(useDialog().opened.value).toMatchObject({ title: "Delete", reference: { recordId: "p1" } });
        expect(reload).toHaveBeenCalled();
    });

    it("says so when it names a form that nothing holds", () => {
        expect(() =>
            choose(actionOf({ key: "projects.create-project-command", recordId: null, component: null })),
        ).toThrow(FormMissing);
    });
});
