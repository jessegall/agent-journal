// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { composer } from "../testing/composer";
import ChatComposer from "../components/form/ChatComposer.vue";

// An editor that stays open looks at the page once more after the test, when there is none any more.
enableAutoUnmount(afterEach);

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {},
    usePage: () => ({ props: { composer } }),
    useForm: (data: Record<string, unknown>) => reactive({ ...data, errors: {}, processing: false, post }),
}));

const { default: ScriptChatStart } = await import("./ChatStart.vue");

const start = {
    notice: { icon: "speech", title: "Write it together", text: "Say what it must do." },
    placeholder: "Describe the script",
    sendLabel: "Send",
    url: "/scripts/s1/chat",
    hasAccount: true,
    addAccountLabel: "Add an account",
    addAccountHref: "/accounts",
} as const;

it("starts the chat with the first message", async () => {
    const view = mount(ScriptChatStart, { props: { start } });

    await view.findComponent(ChatComposer).vm.$emit("update:modelValue", "Refuse a stop without tests");
    await view.findComponent(ChatComposer).vm.$emit("send");

    expect(post.mock.calls[0][0]).toBe("/scripts/s1/chat");
});

it("shows the way to an account instead of the box while there is none", () => {
    const view = mount(ScriptChatStart, { props: { start: { ...start, hasAccount: false } } });

    expect(view.findComponent(ChatComposer).exists()).toBe(false);
    expect(view.get("a").attributes("href")).toBe("/accounts");
});
