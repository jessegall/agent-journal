// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PageActionButton from "@components/button/PageActionButton.vue";
import ChatArchived from "./ChatArchived.vue";

it("says the chat is archived and offers to take it out", () => {
    const unarchive = { label: "Unarchive" } as never;
    const wrapper = shallowMount(ChatArchived, {
        props: { unarchive },
        global: { stubs: { ChatClosedLine: false }, renderStubDefaultSlot: true },
    });

    expect(wrapper.text()).toContain("Archived");
    expect(wrapper.findComponent(PageActionButton).props("action")).toEqual(unarchive);
});
