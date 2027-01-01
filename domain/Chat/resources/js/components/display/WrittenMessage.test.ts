// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import WrittenMessage from "./WrittenMessage.vue";

it("keeps the element of a code block when the same words are given again with new places", async () => {
    const wrapper = mount(WrittenMessage, {
        props: { text: "Look:\n```ts\none();\n```", places: [] },
        global: { stubs: { WrittenCodeBlock: { template: "<pre data-code />" } } },
    });
    const drawn = wrapper.find("[data-code]").element;

    await wrapper.setProps({ places: [] });

    expect(wrapper.find("[data-code]").element).toBe(drawn);
});
