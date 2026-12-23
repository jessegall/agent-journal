// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { composer } from "../../testing/composer";

// An editor that stays open looks at the page once more after the test, when there is none any more.
enableAutoUnmount(afterEach);

vi.mock("@inertiajs/vue3", async (load) => ({ ...(await load<object>()), usePage: () => ({ props: { composer } }) }));

const { default: NewChatComposer } = await import("./NewChatComposer.vue");

it("keeps two rows and the toolbar, and sends a file only after the chat can be started", async () => {
    const file = new File(["notes"], "notes.txt");
    const view = mount(NewChatComposer, {
        props: { body: "", files: [file], isSending: false, isSendable: false },
        slots: { default: "<span>Choose an agent</span>" },
    });
    const field = view.get("textarea");
    const send = view.get("[data-new-chat-send]");

    expect(field.attributes("rows")).toBe("2");
    expect(view.text()).toContain("Choose an agent");
    expect(send.attributes("disabled")).toBeDefined();
    await field.trigger("keydown", { key: "Enter" });
    expect(view.emitted("send")).toBeUndefined();

    await view.setProps({ isSendable: true });
    expect(send.attributes("disabled")).toBeUndefined();
    await field.trigger("keydown", { key: "Enter" });
    expect(view.emitted("send")).toHaveLength(1);

    await view.setProps({ isSending: true });
    expect(field.attributes("readonly")).toBeDefined();
    await field.trigger("keydown", { key: "Enter" });
    expect(view.emitted("send")).toHaveLength(1);
    view.unmount();
});
