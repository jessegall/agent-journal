// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { nextTick } from "vue";

type Listener = (event: { detail: { visit: { id: string; method: string } } }) => void;

const listeners = vi.hoisted(() => new Map<string, Listener[]>());

vi.mock("@inertiajs/vue3", async (original) => {
    const inertia = await original<typeof import("@inertiajs/vue3")>();
    const on = (name: string, listener: Listener) => listeners.set(name, [...(listeners.get(name) ?? []), listener]);

    return { ...inertia, router: { ...inertia.router, on } };
});

const { default: BaseButton } = await import("./BaseButton.vue");
const { default: PrimaryButton } = await import("./PrimaryButton.vue");
const { useRouterMiddleware } = await import("@/framework/routerMiddleware");
const { pressedControlRegistry } = await import("@/framework/pressedControls");

pressedControlRegistry.watchPresses();
useRouterMiddleware([pressedControlRegistry]);

function emit(name: string, id: string): void {
    listeners.get(name)?.forEach((listener) => listener({ detail: { visit: { id, method: "post" } } }));
}

it("opens another site's address in a new tab as a plain link", () => {
    const button = mount(BaseButton, {
        props: { href: "https://auth.openai.com/codex/device" },
        slots: { default: "Open" },
    });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("target")).toBe("_blank");
    expect(button.attributes("rel")).toBe("noopener noreferrer");
});

it("keeps a full address of the journal itself in the app, not a new tab", () => {
    const href = `${window.location.origin}/threads/new`;
    const button = mount(BaseButton, { props: { href }, slots: { default: "New thread" } });

    expect(button.attributes("target")).toBeUndefined();
});

it("takes no second press while it is pending, and shows its spinner", () => {
    const button = mount(PrimaryButton, { props: { pending: true }, slots: { default: "Save" } });

    expect(button.attributes()).toMatchObject({ type: "button", disabled: "", "aria-busy": "true" });
    expect(button.find("span").classes()).toContain("invisible");
});

it("saves the file at an address of the journal as a plain link", () => {
    const href = `${window.location.origin}/instructions/01abc/download`;
    const button = mount(BaseButton, { props: { href, download: true }, slots: { default: "Download" } });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("download")).toBeDefined();
    expect(button.attributes("target")).toBeUndefined();
});

it("downloads a file from a framed button as a plain link, never a page visit", () => {
    const button = mount(PrimaryButton, {
        props: { href: "/files/u1", download: true },
        slots: { default: "Download" },
    });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("download")).toBeDefined();
});

it("shows its spinner and takes no second press while the request its press sent is on its way, by itself", async () => {
    const button = mount(PrimaryButton, {
        attachTo: document.body,
        attrs: { onClick: () => emit("start", "save-1") },
        slots: { default: "Save" },
    });

    await button.trigger("click");

    expect(button.attributes()).toMatchObject({ disabled: "", "aria-busy": "true" });

    emit("finish", "save-1");
    await nextTick();

    expect(button.attributes("disabled")).toBeUndefined();
    button.unmount();
});
