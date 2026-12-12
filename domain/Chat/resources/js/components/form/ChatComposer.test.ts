// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, expect, it } from "vitest";
import ChatComposer from "./ChatComposer.vue";

const props = { modelValue: "", placeholder: "Write a message", sendLabel: "Send", isSending: false };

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
