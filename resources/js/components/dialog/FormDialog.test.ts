// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { defineComponent, reactive, shallowRef } from "vue";
import type { CreationFormData, DialogDraftData, PageActionData } from "@/generated/types/core";
import { translate } from "@shared/translate";

type DraftOptions = { onSuccess: (page: { props: Record<string, unknown> }) => void };

const reload = vi.hoisted(() => vi.fn());
const page = reactive({ props: {} as Record<string, unknown>, flash: {}, url: "/tasks" });
const dialogDraft = shallowRef<DialogDraftData | null>(null);
const draftPosts: { data: Record<string, unknown>; options: DraftOptions }[] = [];
const posts: Record<string, unknown>[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    useProp: () => ({ value: dialogDraft }),
    usePage: () => page,
    router: { reload, visit: vi.fn(), replaceProp: vi.fn(), on: () => () => undefined },
    useForm: (data: Record<string, unknown>) => {
        const form: Record<string, unknown> = reactive({
            ...data,
            processing: false,
            errors: {},
            transform: () => undefined,
            post: (_url: string, options: DraftOptions) => {
                if ("sentence" in data) draftPosts.push({ data, options });
                else posts.push(Object.fromEntries(Object.keys(data).map((name) => [name, form[name]])));
            },
        });

        return form;
    },
}));
const drawn = vi.hoisted(() => ({ component: undefined as unknown }));

vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => drawn.component }));

const { default: PageActionHost } = await import("./PageActionHost.vue");
const { default: PageActionButton } = await import("@components/button/PageActionButton.vue");
const { default: FormDialog } = await import("./FormDialog.vue");
const { useDialog } = await import("@shared/useDialog");
const { finishDialogRead } = await import("@shared/testing/openedDialog");

drawn.component = FormDialog;

const reference = { key: "tasks.new-task-dialog", recordId: null, component: { owner: null, path: "form" } };

const action = {
    label: "New task",
    icon: null,
    href: null,
    dialog: reference,
    options: [],
    isDrafted: true,
    optionsLabel: null,
    only: [],
    method: "get",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    adds: null,
    key: null,
} as unknown as PageActionData;

const field = {
    placeholder: null,
    value: "",
    options: [],
    chosen: [],
    hint: null,
    parentName: null,
    component: null,
    enabledWhile: null,
};
const me = {
    value: "me",
    label: "Me",
    parentValue: null,
    note: null,
    isUnavailable: false,
    dangerSubmit: null,
    icon: null,
    dialog: null,
};
const form: CreationFormData = {
    dialog: { key: "tasks.create", recordId: null, component: null },
    title: "New task",
    fields: [
        { ...field, name: "title", label: "Title", type: "text" },
        { ...field, name: "brief", label: "Brief", type: "multiline" },
        {
            ...field,
            name: "holder",
            label: "Assignee",
            type: "choice",
            value: "me",
            options: [me],
            searchesServer: true,
        },
    ],
    submit: "Create task",
    cancel: "Cancel",
    url: "/tasks",
    draftUrl: "/drafts",
    description: null,
} as unknown as CreationFormData;

const openedAs = { key: reference.key, recordId: null };
const waiting = { id: "d1", dialog: form.dialog, status: "waiting", values: {}, refusal: null } as DialogDraftData;

/** The server answered the read of the dialog. */
async function answer(fields = form.fields): Promise<void> {
    page.props = { dialog: { ...form, fields, openedAs } };
    await flushPromises();
    finishDialogRead();
}

async function press(label: string): Promise<void> {
    [...document.body.querySelectorAll("button")]
        .find((button) => button.textContent?.trim() === label || button.getAttribute("aria-label") === label)
        ?.click();
    await flushPromises();
}

function openNewTask() {
    const host = defineComponent({
        components: { PageActionHost, PageActionButton },
        setup: () => ({ action }),
        template: '<PageActionHost><PageActionButton :action="action" /></PageActionHost>',
    });

    mount(host, { attachTo: document.body, global: { stubs: { transition: false } } });

    return press("New task");
}

describe("a form that comes with its dialog", () => {
    afterEach(() => {
        useDialog().close();
        document.body.innerHTML = "";
        page.props = {};
        dialogDraft.value = null;
        reload.mockClear();
        draftPosts.length = 0;
        posts.length = 0;
    });

    it("opens first, waits for its form, and fills it from a draft with a holder it was not given", async () => {
        await openNewTask();

        expect(reload.mock.calls[0][0]).toMatchObject({ only: ["dialog"] });
        expect(document.body.querySelector("[data-reading-wait]")).not.toBeNull();

        await answer();
        const sentence = document.body.querySelector("[data-creation-sentence]") as HTMLInputElement;
        sentence.value = "Ada fixes the socket";
        sentence.dispatchEvent(new Event("input"));
        await flushPromises();
        await press(translate("core.frontend.dialog.creation.draft"));

        expect(draftPosts[0]?.data.dialog).toBe("tasks.create");

        draftPosts[0]?.options.onSuccess({ props: { dialogDraft: waiting } });
        const values = { title: "Fix the socket", brief: "It drops.", holder: "ada" };
        dialogDraft.value = { ...waiting, status: "filled", values } as DialogDraftData;
        await flushPromises();

        expect(reload.mock.calls.at(-1)?.[0]).toMatchObject({ only: ["dialog.fields"], data: { chosen: "ada" } });

        const ada = { ...me, value: "ada", label: "Ada · Billing" };
        await answer([...form.fields.slice(0, 2), { ...form.fields[2], options: [me, ada] }]);

        expect(document.body.querySelector('[data-creation-field="holder"]')?.textContent).toContain("Ada · Billing");

        await press("Create task");

        expect(posts).toEqual([values]);
    });

    it("stays closed when it was closed before its form came", async () => {
        await openNewTask();
        await press("Close");
        await answer();

        expect(document.body.querySelector('[role="dialog"]')).toBeNull();
    });
});
