// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { composer } from "../../testing/composer";

// An editor that stays open looks at the page once more after the test, when there is none any more.
enableAutoUnmount(afterEach);

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }));

vi.mock("@inertiajs/vue3", async (load) => ({ ...(await load<object>()), usePage: () => page }));

const { default: ChatComposer } = await import("./ChatComposer.vue");
const { default: ComposerAttach } = await import("./ComposerAttach.vue");

const props = { modelValue: "", placeholder: "Write a message", sendLabel: "Send", isSending: false };

beforeEach(() => {
    page.props = { composer };
});

afterEach(() => {
    document.body.innerHTML = "";
});

it("takes the keyboard when it is shown", async () => {
    mount(ChatComposer, { attachTo: document.body, props });
    await flushPromises();

    expect(document.activeElement).toBe(document.body.querySelector("textarea"));
});

it("takes the keyboard again when asked to", async () => {
    const composer = mount(ChatComposer, { attachTo: document.body, props });
    await flushPromises();
    (document.activeElement as HTMLElement).blur();

    composer.vm.focus();

    expect(document.activeElement).toBe(document.body.querySelector("textarea"));
});

const stop = { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false };

function actionOf(view: ReturnType<typeof mount>): string | undefined {
    return view.get("[data-chat-action]").attributes("data-chat-action");
}

it("shows the one thing the button does in each state, and no button while it can do nothing", async () => {
    const view = mount(ChatComposer, { props });
    expect(view.find("[data-chat-action]").exists()).toBe(false);

    await view.setProps({ stop });
    expect(actionOf(view)).toBe("stop");
    expect(view.get("[data-chat-action]").attributes("aria-label")).toBe("Stop");

    await view.setProps({ modelValue: "Hello" });
    expect(actionOf(view)).toBe("send");
    expect(view.get("[data-chat-action]").attributes("aria-label")).toBe("Send");

    await view.setProps({ isSending: true });
    expect(actionOf(view)).toBe("sending");

    await view.setProps({ isSending: false, modelValue: "", stop: { ...stop, isRequested: true } });
    expect(actionOf(view)).toBe("stopping");
    expect(view.get("[data-chat-action]").attributes("aria-busy")).toBe("true");
});

it("sends with Enter and with the button, and never stops with Enter", async () => {
    const view = mount(ChatComposer, { props: { ...props, stop } });
    await view.get("textarea").trigger("keydown", { key: "Enter" });
    expect(view.emitted("send")).toBeUndefined();
    expect(view.emitted("stop")).toBeUndefined();

    await view.setProps({ modelValue: "Hello" });
    await view.get("textarea").trigger("keydown", { key: "Enter" });
    await view.get("[data-chat-action]").trigger("click");
    expect(view.emitted("send")).toHaveLength(2);
});

it("sends nothing with Enter while a message is on its way, as the button", async () => {
    const view = mount(ChatComposer, { props: { ...props, modelValue: "Hello", isSending: true } });

    await view.get("textarea").trigger("keydown", { key: "Enter" });
    await view.get("[data-chat-action]").trigger("click");

    expect(view.emitted("send")).toBeUndefined();
});

it("takes no click on Stop in its first half second", async () => {
    vi.useFakeTimers();
    const view = mount(ChatComposer, { props: { ...props, stop } });

    await view.get("[data-chat-action]").trigger("click");
    expect(view.emitted("stop")).toBeUndefined();

    await vi.advanceTimersByTimeAsync(500);
    await view.get("[data-chat-action]").trigger("click");
    expect(view.emitted("stop")).toHaveLength(1);
    vi.useRealTimers();
});

it("cancels the reply with Escape first, then stops on the second press, with a message half written", async () => {
    vi.useFakeTimers();
    const replyTo = { id: "m1", authorName: "Ada", text: "Done", isByViewer: false };
    const view = mount(ChatComposer, { props: { ...props, modelValue: "Wait", stop, replyTo } });
    const field = view.get("textarea");

    await field.trigger("keydown", { key: "Escape" });
    expect(view.emitted("cancelReply")).toHaveLength(1);

    await view.setProps({ replyTo: null });
    await field.trigger("keydown", { key: "Escape" });
    expect(view.find("[data-chat-stop-hint]").exists()).toBe(true);
    expect(view.emitted("stop")).toBeUndefined();

    await vi.advanceTimersByTimeAsync(3000);
    expect(view.find("[data-chat-stop-hint]").exists()).toBe(false);

    await field.trigger("keydown", { key: "Escape" });
    await field.trigger("keydown", { key: "Escape" });
    expect(view.emitted("stop")).toHaveLength(1);
    expect(view.emitted("update:modelValue")).toBeUndefined();
    vi.useRealTimers();
});

it("shows the hint to press Escape again above the text while it shows", async () => {
    const view = mount(ChatComposer, { props: { ...props, stop } });

    expect(view.find("[data-chat-stop-hint]").exists()).toBe(false);

    await view.get("textarea").trigger("keydown", { key: "Escape" });

    expect(view.find("[data-chat-stop-hint]").exists()).toBe(true);
});

it("is one slim line until the text takes a second line, and stays open until it is emptied", async () => {
    const view = mount(ChatComposer, { props });

    expect(view.attributes("data-expanded")).toBeUndefined();

    await view.setProps({ modelValue: "First line\nsecond line" });
    expect(view.attributes("data-expanded")).toBe("true");

    await view.setProps({ modelValue: "First line" });
    expect(view.attributes("data-expanded")).toBe("true");

    await view.setProps({ modelValue: "" });
    expect(view.attributes("data-expanded")).toBeUndefined();
});

it("sends files alone with Enter, with nothing written", async () => {
    const view = mount(ChatComposer, { props: { ...props, files: [new File(["a"], "a.txt")] } });

    expect(view.get("textarea").attributes("placeholder")).toBe(props.placeholder);

    await view.get("textarea").trigger("keydown", { key: "Enter" });

    expect(view.emitted("send")).toHaveLength(1);
});

it("keeps the send button at the right, below a message of more lines", async () => {
    const view = mount(ChatComposer, { props: { ...props, modelValue: "one" } });

    await view.setProps({ modelValue: "one\ntwo" });

    const place = view.get("[data-chat-action-place]");

    expect(place.element.parentElement?.classList.contains("grid")).toBe(true);
    expect(place.classes()).toEqual(expect.arrayContaining(["col-start-3", "row-start-2"]));
});

it("holds a message with a key back until the key is taken out", async () => {
    const key = "ghp_" + "a".repeat(24);
    const view = mount(ChatComposer, { props: { ...props, modelValue: `use ${key} here` } });

    await view.get("textarea").trigger("keydown", { key: "Enter" });

    expect(view.emitted("send")).toBeUndefined();

    await view.get("[data-chat-remove-key]").trigger("click");

    expect(view.emitted("update:modelValue")).toEqual([["use  here"]]);
});

it("adds pasted files beside the ones it holds, and leaves pasted words to the field", async () => {
    const [held, pasted] = [new File(["a"], "a.txt"), new File(["b"], "b.png")];
    const view = mount(ChatComposer, { props: { ...props, files: [held] } });
    const paste = (files: File[], text: string): Event =>
        Object.assign(new Event("paste", { cancelable: true }), {
            clipboardData: { files, getData: (type: string) => (type === "text/plain" ? text : "") },
        });

    const files = paste([pasted], "b.png");
    view.get("textarea").element.dispatchEvent(files);

    expect(files.defaultPrevented).toBe(true);
    expect(view.emitted("update:files")).toEqual([[[held, pasted]]]);

    const words = paste([], "Hello");
    view.get("textarea").element.dispatchEvent(words);

    expect(words.defaultPrevented).toBe(false);
    expect(view.emitted("update:files")).toHaveLength(1);
});

it("has the keyboard again after files were chosen", async () => {
    const view = mount(ChatComposer, { attachTo: document.body, props });
    await flushPromises();
    const paperclip = view.get<HTMLButtonElement>("[data-chat-attach]").element;
    paperclip.focus();
    expect(document.activeElement).toBe(paperclip);

    view.getComponent(ComposerAttach).vm.$emit("add", [new File(["a"], "a.txt")]);

    expect(document.activeElement).toBe(view.get("textarea").element);
});
