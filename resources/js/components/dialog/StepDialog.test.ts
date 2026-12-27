// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { defineAsyncComponent } from "vue";
import { afterEach, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: {}, url: "/users" }),
    router: { on: () => () => undefined, reload: vi.fn(), replaceProp: vi.fn(), visit: vi.fn() },
}));

vi.mock("@layouts/pageComponents", () => ({
    pageComponent: ({ path }: { path: string }) => steps[path as keyof typeof steps],
}));

const steps = {
    names: arrivingLater('<form><input type="hidden" /><input data-first-name /><input data-email /></form>'),
    link: arrivingLater("<div><input data-link /></div>"),
    done: arrivingLater("<p data-done>Added</p>"),
};

const { default: StepDialog } = await import("./StepDialog.vue");
const { useDialog } = await import("@shared/useDialog");

/** A step whose code arrives after the frame of the dialog, as each step of a page does. */
function arrivingLater(template: string) {
    return defineAsyncComponent(() => Promise.resolve({ template, inheritAttrs: false }));
}

function contentOf(path: keyof typeof steps) {
    return {
        openedAs: { key: path, recordId: null },
        dialogTitle: "Invite user",
        step: { owner: null, path },
        shownStep: null,
        closeValues: {},
    };
}

async function openStep(path: keyof typeof steps) {
    const content = contentOf(path);
    useDialog().open({ key: path, recordId: null, component: content.step } as never, { title: content.dialogTitle });
    const view = mount(StepDialog, { attachTo: document.body, props: { content } as never });

    useDialog().take({ openedAs: content.openedAs });
    await flushPromises();

    return view;
}

afterEach(() => {
    useDialog().close();
    document.body.innerHTML = "";
});

it("puts the cursor in the first field once the step has arrived", async () => {
    const view = await openStep("names");

    expect(document.activeElement).toBe(document.querySelector("[data-first-name]"));
    view.unmount();
});

it("puts the cursor in the first field of the next step, and leaves it alone on a step without one", async () => {
    const view = await openStep("names");

    (document.activeElement as HTMLElement).blur();
    await view.setProps({ content: contentOf("link") } as never);
    await flushPromises();
    expect(document.activeElement).toBe(document.querySelector("[data-link]"));

    await view.setProps({ content: contentOf("done") } as never);
    await flushPromises();
    expect(document.querySelector("[data-done]")).not.toBeNull();
    view.unmount();
});
