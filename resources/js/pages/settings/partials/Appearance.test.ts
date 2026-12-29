// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it } from "vitest";
import Select from "@components/form/Select.vue";
import { COLOR_SCHEME_CHOICE } from "@shared/colorSchemes";
import { readStored } from "@shared/browserStorage";
import Appearance from "./Appearance.vue";

it("keeps the chosen code colours in this browser", async () => {
    const wrapper = shallowMount(Appearance, {
        global: { stubs: { SettingGroup: false }, renderStubDefaultSlot: true },
    });

    wrapper.findComponent(Select).vm.$emit("update:modelValue", "darcula");
    await wrapper.vm.$nextTick();

    expect(readStored("local", COLOR_SCHEME_CHOICE)).toBe("darcula");
});
