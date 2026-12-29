// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, nextTick, shallowRef } from "vue";
import type { CreationFormData, PageActionData } from "@/generated/types/core";

const visit = vi.fn();
let leavePage: () => void = () => undefined;
let holdVisits = false;
let answerVisit: () => void = () => undefined;

vi.mock("@inertiajs/vue3", () => ({
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: {}, url: "/" }),
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post: () => undefined }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        visit: (href: string, options: { onFinish?: (visit: object) => void }) => {
            visit(href, options);
            answerVisit = () => options.onFinish?.({});

            if (!holdVisits) answerVisit();
        },
        on: (_event: string, listener: (event: { detail: object }) => void) => {
            leavePage = () => listener({ detail: {} });

            return () => undefined;
        },
    },
}));

const { default: PageActionHost } = await import("./PageActionHost.vue");
const { default: PageActionButton } = await import("@components/button/PageActionButton.vue");
const { provideActionScope } = await import("@shared/usePageActions");
const { default: DangerButton } = await import("@components/button/DangerButton.vue");
const { default: PrimaryButton } = await import("@components/button/PrimaryButton.vue");

const action: PageActionData = {
    label: "Delete",
    icon: null,
    href: "/notes/1",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    adds: null,
    key: null,
};

const scopeForms = shallowRef<CreationFormData[]>([]);

/** A part of a page that holds the forms of scopeForms. */
const Scope = defineComponent({
    setup: (_props, { slots }) => {
        provideActionScope(() => scopeForms.value);

        return () => slots.default?.();
    },
});

function draw(given: Partial<PageActionData>, stubs: Record<string, boolean> = {}) {
    return mount(
        {
            components: { PageActionHost, PageActionButton, Scope },
            props: ["action"],
            template: '<PageActionHost><Scope><PageActionButton :action="action" /></Scope></PageActionHost>',
        },
        { attachTo: document.body, props: { action: { ...action, ...given } }, global: { stubs } },
    );
}

function editForm(title: string): CreationFormData {
    return {
        dialog: { key: "documents.edit", recordId: null, component: null },
        title,
        fields: [],
        submit: "Save",
        cancel: "Cancel",
        url: "/documents/1",
        draftUrl: null,
        description: null,
        isDangerous: false,
    };
}

/** The browser moved to the path, as a visit ends. */
async function visitPath(path: string): Promise<void> {
    window.history.pushState({}, "", path);
    leavePage();
    await flushPromises();
}

const pressed = (selector: string) => {
    document.querySelector<HTMLElement>(selector)?.click();

    return flushPromises();
};

describe("PageActionHost", () => {
    beforeEach(() => {
        visit.mockClear();
        scopeForms.value = [];
        holdVisits = false;
    });
    afterEach(() => {
        document.body.innerHTML = "";
    });

    it("draws an action that only goes to its address as a link", () => {
        expect(draw({ method: "get" }).get("a").attributes("href")).toBe("/notes/1");
    });

    it("posts an action at once and keeps the page as it is", async () => {
        await draw({ only: ["results"] })
            .get("button")
            .trigger("click");

        expect(visit).toHaveBeenCalledWith(
            "/notes/1",
            expect.objectContaining({
                method: "post",
                only: ["results"],
                preserveScroll: true,
                preserveState: true,
            }),
        );
    });

    it("says below what it asks what a confirmed action does", async () => {
        await draw({ confirm: "Delete this rule?", confirmLine: "It is gone for good." })
            .get("button")
            .trigger("click");

        const dialog = document.querySelector("[role=alertdialog]");

        expect(dialog?.textContent).toContain("Delete this rule?");
        expect(dialog?.textContent).toContain("It is gone for good.");
        expect(visit).not.toHaveBeenCalled();
    });

    it.each([
        ["its own words", { label: "Delete rule" }, "Delete rule"],
        ["the shorter ones it was given", { label: "Delete rule", confirmLabel: "Delete" }, "Delete"],
    ])("names the button that confirms with %s", async (_name, given, words) => {
        await draw({ confirm: "Delete this rule?", ...given })
            .get("button")
            .trigger("click");

        expect(document.querySelector("[data-action-confirm]")?.textContent?.trim()).toBe(words);
    });

    it.each([
        ["a plain", false, DangerButton, PrimaryButton],
        ["a dangerous", true, PrimaryButton, DangerButton],
    ])("confirms %s question with the button of its sort", async (_sort, isDangerous, absent, shown) => {
        const host = draw({ confirm: "Sure?", isDangerous });

        await host.get("button").trigger("click");

        expect(host.findComponent(shown).exists()).toBe(true);
        expect(host.findComponent(absent).exists()).toBe(false);
    });

    it("opens the form the action was chosen with, also when the scope's forms change before the confirmation is answered", async () => {
        scopeForms.value = [editForm("Edit the first document")];
        await draw({
            href: null,
            dialog: { key: "documents.edit", recordId: null, component: null },
            confirm: "Edit it?",
        })
            .get("button")
            .trigger("click");
        scopeForms.value = [editForm("Edit the second document")];

        await pressed("[data-action-confirm]");

        expect(document.body.textContent).toContain("Edit the first document");
        expect(document.body.textContent).not.toContain("Edit the second document");
    });

    it("keeps the form drawn while it closes, and draws it anew when it opens again", async () => {
        scopeForms.value = [editForm("Edit the document")];
        const button = draw(
            { href: null, dialog: { key: "documents.edit", recordId: null, component: null } },
            { transition: false },
        ).get("button");
        await button.trigger("click");
        const firstDialog = document.querySelector('[role="dialog"]');

        firstDialog?.querySelector("footer")?.querySelector("button")?.click();
        await nextTick();

        expect(firstDialog?.isConnected).toBe(true);

        await button.trigger("click");

        const dialogs = [...document.querySelectorAll('[role="dialog"]')];

        expect(dialogs.at(-1)).not.toBe(firstDialog);
    });

    it("asks to confirm an action first and sends it once", async () => {
        await draw({ confirm: "Delete this rule?" }).get("button").trigger("click");
        expect(visit).not.toHaveBeenCalled();
        expect(document.querySelector('[role="alertdialog"]')?.textContent).toContain("Delete this rule?");

        await pressed("[data-action-confirm]");

        expect(visit).toHaveBeenCalledTimes(1);
        expect(document.querySelector('[role="alertdialog"]')).toBeNull();
    });

    it.each([
        ["Cancel", () => pressed("[data-action-cancel]")],
        ["another page", () => visitPath(`/elsewhere-${Math.random()}`)],
    ])("sends nothing after %s", async (_name, leave) => {
        await draw({ confirm: "Delete this rule?" }).get("button").trigger("click");
        await leave();

        expect(visit).not.toHaveBeenCalled();
        expect(document.querySelector('[role="alertdialog"]')).toBeNull();
    });

    it("keeps the confirmation open when a visit comes back to the same page", async () => {
        await draw({ confirm: "Delete this rule?" }).get("button").trigger("click");
        await visitPath(window.location.pathname);

        expect(document.querySelector('[role="alertdialog"]')?.textContent).toContain("Delete this rule?");
    });

    describe("while the confirmed action is on its way", () => {
        const busy = () => document.querySelector("[data-action-confirm]")?.getAttribute("aria-busy");
        const dialogOpen = () => document.querySelector('[role="alertdialog"]') !== null;

        beforeEach(async () => {
            holdVisits = true;
            await draw({ confirm: "Delete this rule?" }).get("button").trigger("click");
            await pressed("[data-action-confirm]");
        });

        // One that is left open would stand in the way of the next.
        afterEach(async () => {
            answerVisit();
            await flushPromises();
        });

        it("keeps the confirmation open with its button spinning until the answer comes", () => {
            expect(visit).toHaveBeenCalledTimes(1);
            expect(dialogOpen()).toBe(true);
            expect(busy()).toBe("true");
        });

        it("closes the confirmation once the answer comes", async () => {
            answerVisit();
            await flushPromises();

            expect(dialogOpen()).toBe(false);
        });

        it.each([
            ["Cancel", () => pressed("[data-action-cancel]")],
            ["the cross", () => pressed('[role="alertdialog"] button')],
        ])("does nothing when %s is pressed meanwhile", async (_name, press) => {
            await press();

            expect(dialogOpen()).toBe(true);
            expect(busy()).toBe("true");
        });

        it("sends nothing a second time when the confirm button is pressed again", async () => {
            await pressed("[data-action-confirm]");

            expect(visit).toHaveBeenCalledTimes(1);
        });

        it("closes at once when the page changes, before the answer comes", async () => {
            await visitPath(`/elsewhere-${Math.random()}`);

            expect(dialogOpen()).toBe(false);
        });
    });
});
