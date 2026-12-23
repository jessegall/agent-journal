// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { ReloadOptions } from "@inertiajs/core";

const reads: ReloadOptions[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: {} }),
    router: {
        on: () => () => undefined,
        reload: (options: ReloadOptions) => reads.push(options),
        replaceProp: vi.fn(),
    },
}));

const { default: OpenedDialog } = await import("./OpenedDialog.vue");
const { useDialog } = await import("@shared/useDialog");

const REFERENCE = { key: "notes.show", recordId: "n1", component: { path: "components/Note" } };

function openNote(slots: Record<string, string> = {}) {
    useDialog().open(REFERENCE as never, { title: "Note 1" });

    return mount(OpenedDialog, {
        attachTo: document.body,
        props: { closeLabel: "Close", bodyHeight: "middle" },
        slots: { default: "<p data-note>The note</p>", ...slots },
    });
}

function bringNote(): Promise<void> {
    useDialog().take({ openedAs: { key: REFERENCE.key, recordId: REFERENCE.recordId } });

    return nextTick();
}

function shown(selector: string): HTMLElement | null {
    return document.body.querySelector<HTMLElement>(selector);
}

afterEach(() => {
    useDialog().close();
    document.body.innerHTML = "";
    reads.length = 0;
});

it("has its full height before it is read, and keeps it once the content is there", async () => {
    const view = openNote();
    await nextTick();
    const heightBefore = shown("[data-dialog-body]")?.className;

    expect(shown("[data-reading-wait]")).not.toBeNull();
    expect(shown('[role="dialog"]')?.textContent).toContain("Note 1");

    await bringNote();

    expect(shown("[data-note]")).not.toBeNull();
    expect(shown("[data-dialog-body]")?.className).toBe(heightBefore);
    expect(heightBefore).toContain("h-80");
    view.unmount();
});

it("shows Close from the first frame, and what it was read for at the left once it is there", async () => {
    const view = openNote({ secondary: "<button>Inspect</button>" });
    await nextTick();

    expect([...document.body.querySelectorAll("footer button")].map((button) => button.textContent?.trim())).toEqual([
        "Close",
    ]);

    await bringNote();

    expect([...document.body.querySelectorAll("footer button")].map((button) => button.textContent?.trim())).toEqual([
        "Inspect",
        "Close",
    ]);
    view.unmount();
});

it("shows the way out of a form together with its action", async () => {
    const view = openNote({ actions: "<button>Save</button>" });
    await nextTick();

    expect(document.body.querySelectorAll("footer button")).toHaveLength(0);

    await bringNote();

    expect(document.body.querySelectorAll("footer button")).toHaveLength(2);
    view.unmount();
});

it("puts the cursor in its first field once it is read", async () => {
    const view = openNote({ default: "<input data-first>" });
    await nextTick();
    await nextTick();

    await bringNote();
    await nextTick();

    expect(document.activeElement).toBe(shown("[data-first]"));
    view.unmount();
});
